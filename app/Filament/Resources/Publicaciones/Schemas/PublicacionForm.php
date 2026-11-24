<?php

namespace App\Filament\Resources\Publicaciones\Schemas;

use App\Archivos\CompresorDePdf;
use App\Filament\Campos\CamposDeFicha;
use App\Models\Publicacion;
use Filament\Forms\Components\DateTimePicker;
use CasaDelPueblo\Sitio\Data\Catalogo;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class PublicacionForm
{
    /**
     * Los primeros tramos de las rutas del sitio: un atajo no puede ser uno.
     * Vive en CamposDeFicha desde el 2026-10-28 (lo usan las cuatro fichas).
     *
     * @return array<int, string>
     */
    public static function tramosReservados(): array
    {
        return CamposDeFicha::tramosReservados();
    }

    public static function configure(Schema $schema): Schema
    {
        /*
         * DOS COLUMNAS (2026-11-12): a la izquierda lo que se escribe (título,
         * resumen, cuerpo); a la derecha lo que se ajusta (estado y fecha,
         * portada y documentos, tipo, dirección y enlace corto). Ver
         * CamposDeFicha::enDosColumnas().
         */
        return CamposDeFicha::enDosColumnas($schema,
            principal: [
                Section::make('La noticia o actividad')
                    ->schema([
                        TextInput::make('titulo')
                            ->label('Título')
                            ->required()
                            ->maxLength(180)
                            ->live(onBlur: true)
                            // El slug se propone solo al escribir el título, pero
                            // SOLO mientras la publicación es nueva. En una que ya
                            // existe, ✨ junto a la dirección la vuelve a sacar del
                            // título, y la vieja sigue llevando a la ficha.
                            ->afterStateUpdated(function (?string $state, callable $set, ?Publicacion $record): void {
                                if ($record === null) {
                                    $set('slug', Str::slug((string) $state));
                                }
                            })
                            ->columnSpanFull(),

                        Textarea::make('resumen')
                            ->label('Resumen')
                            ->required()
                            ->rows(3)
                            ->maxLength(400)
                            ->helperText('Es lo que se lee en la lista de la portada y lo que sale en Google. Una o dos frases.')
                            ->columnSpanFull(),

                        /*
                         * EL CUERPO, CON IMÁGENES Y VÍNCULOS (2026-10-26).
                         *
                         *   «Bloques»   una imagen o gráfica con su colocación y
                         *               su recorte (ImagenBloque), o un botón de
                         *               contacto o de red (ContactoBloque)
                         *   «Vínculos»  el desplegable «Agregar vínculo de
                         *               red/contacto»: mete el WhatsApp, el
                         *               correo o una red COMO TEXTO dentro del
                         *               párrafo. Se guarda la vía, no el número:
                         *               se resuelve al pintar con lo del panel
                         *
                         * Lo pinta App\Contenido\CuerpoRico, que además lo sanea.
                         * Los mismos botones que el sitio sabe pintar, ni uno
                         * más: un botón que guarda algo que la página va a
                         * ignorar es una promesa rota.
                         */
                        CamposDeFicha::cuerpo('cuerpo', 'Cuerpo', ''),
                    ]),
            ],
            lateral: [
                Section::make('Publicación en el sitio')
                    ->collapsible()
                    ->schema([
                        Select::make('estado')
                            ->label('Estado')
                            ->options([
                                Publicacion::ESTADO_BORRADOR => 'Borrador · no se ve en el sitio',
                                Publicacion::ESTADO_PUBLICADA => 'Publicada · visible',
                            ])
                            ->default(Publicacion::ESTADO_BORRADOR)
                            ->required(),

                        DateTimePicker::make('publicada_en')
                            ->label('Fecha de aparición')
                            ->default(now())
                            ->seconds(false)
                            ->helperText('Puede ser futura: no aparece en el sitio hasta que llegue esa fecha. No es la fecha de la actividad (ésa va abajo).'),

                    ]),

                /*
                 * SOLO PARA ACTIVIDADES: cuándo y dónde. Con fecha, la lista de
                 * la portada y la ficha enseñan «Cuándo» y «Dónde». Una noticia
                 * los deja vacíos.
                 */
                Section::make('Si es una actividad')
                    ->collapsible()
                    ->description('Para encuentros, jornadas y reuniones. Déjalo vacío en una noticia.')
                    ->schema([
                        DateTimePicker::make('fecha_actividad')
                            ->label('Cuándo es')
                            ->seconds(false)
                            ->native(false)
                            ->displayFormat('j M Y · H:i')
                            ->helperText('Día y hora de la actividad.'),

                        TextInput::make('lugar')
                            ->label('Dónde (localidad o lugar)')
                            ->maxLength(160)
                            ->placeholder('Puente Jula, salón ejidal')
                            ->datalist(fn (): array => Catalogo::localidadesPublicadas())
                            ->helperText('Se sugieren las localidades de «Datos de la Casa»; también se puede escribir otra.'),
                    ]),

                Section::make('Archivos')
                    ->collapsible()
                    ->description('La portada se ve arriba de la ficha. Los documentos son PDF que se pueden descargar desde la ficha (un programa, un aviso, una convocatoria).')
                    ->schema([
                        /*
                         * ->comprimir() LO PRIMERO de la cadena: registra un
                         * afterStateUpdated y Filament los ejecuta en el orden en
                         * que se declaran. Detrás de otro, comprimiría un archivo
                         * que ya se copió a su colección sin comprimir.
                         *
                         * La lista blanca es explícita y no ->image() a secas:
                         * `image/*` deja pasar SVG, que es texto ejecutable con
                         * extensión de imagen.
                         *
                         * ─────────────────────────────────────────────
                         * EL RECORTE FORZADO SE RETIRÓ, Y ESTO ES POR QUÉ
                         * ─────────────────────────────────────────────
                         * Había un `->imageCropAspectRatio('16:10')` aquí. No
                         * era una sugerencia: Filament recortaba el archivo A
                         * 16:10 ANTES DE GUARDARLO, así que lo que sobraba se
                         * perdía para siempre. Un cartel de curso de 1024×1800
                         * entraba y quedaba en 1024×640.
                         *
                         * Tenía sentido cuando la TARJETA recortaba: fijando la
                         * misma proporción, el recuadro del editor era el hueco
                         * de la página y el resultado no sorprendía.
                         *
                         * PERO LA TARJETA DEJÓ DE RECORTAR hace tres rondas: el
                         * marco es un contenedor de alto fijo y la imagen va
                         * dentro entera, con `object-fit: contain`, sobre la
                         * trama azul de la casa. Desde entonces el recorte de
                         * la subida no arreglaba nada — solo tiraba píxeles.
                         *
                         * Y desde que la imagen se puede AMPLIAR a pantalla
                         * completa, tirarlos es justo lo contrario de lo que se
                         * quiere: quien pulsa una imagen la pulsa para ver lo
                         * que no cabía en la tarjeta.
                         *
                         * El editor SIGUE ESTANDO, con la proporción libre y
                         * unas cuantas fijas a mano: recortar pasa a ser una
                         * decisión de quien sube, que era lo que decía el
                         * comentario y no lo que hacía el código.
                         *
                         * OJO: esto vale para las subidas NUEVAS. Lo que ya se
                         * recortó no se puede recuperar; hay que volver a
                         * subirlo.
                         */
                        SpatieMediaLibraryFileUpload::make('portada')
                            ->comprimir()
                            ->label('Portada')
                            ->collection('portada')
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->imageEditor()
                            // `null` es la proporción LIBRE, y va primero para
                            // que sea la que el editor abre por defecto.
                            ->imageEditorAspectRatios([null, '16:10', '16:9', '4:3', '1:1'])
                            ->openable()
                            ->imagePreviewHeight('120')
                            ->maxSize(4096)
                            ->helperText('Mejor apaisada y de 1200 px de ancho o más, pero vale cualquier proporción. JPG, PNG o WebP, hasta 4 MB. Se guarda ENTERA: quien la pulse en la ficha la verá completa. Es también la imagen al compartir el enlace.'),

                        /*
                         * Los PDF de la ficha. También pasan por
                         * ->comprimir(), que aquí llama a Ghostscript: el peso de
                         * un PDF casi siempre viene de imágenes escaneadas a 600
                         * ppp, y bajarlas a 150 le quita el 80-90 % sin que deje
                         * de leerse. Si Ghostscript no está instalado, el archivo
                         * se guarda tal cual y queda dicho en el registro.
                         */
                        SpatieMediaLibraryFileUpload::make('documentos')
                            ->comprimir()
                            ->label('Documentos')
                            ->collection('documentos')
                            ->multiple()
                            ->reorderable()
                            ->appendFiles()
                            ->openable()
                            ->downloadable()
                            ->acceptedFileTypes(['application/pdf'])
                            ->maxSize(20480)
                            /*
                              * LA AYUDA CAMBIA SEGÚN LA MÁQUINA. Sin Ghostscript
                              * los PDF se guardan tal cual y hasta ahora eso solo
                              * se veía en el registro: alguien subía un escaneo
                              * de 30 MB, se guardaba de 30 MB, y en la pantalla
                              * no pasaba nada. Ahora lo dice donde se sube.
                              */
                            ->helperText(fn (): string => 'Solo PDF, hasta 20 MB cada uno. Se recomprimen al subirlos.'
                                .(CompresorDePdf::disponible() ? '' : ' ⚠ Este servidor no tiene Ghostscript instalado, así que los PDF se guardan SIN comprimir. Corre «php artisan archivos:comprobar» para saber cómo instalarlo.')),
                    ]),

                /*
                 * LA DIRECCIÓN Y EL ENLACE CORTO (App\Filament\Campos\
                 * CamposDeFicha): ✨ en los dos, y la dirección vieja sigue
                 * llevando a la ficha. Junto al tipo y el título para Google.
                 */
                Section::make('La ficha')
                    ->collapsible()
                    ->schema([
                        // «+» crea un tipo nuevo sin salir de la ficha.
                        CamposDeFicha::tipoDePublicacionNuevo(Select::make('tipo'))
                            ->label('Tipo')
                            ->options(fn (): array => Publicacion::tipos())
                            ->default(Publicacion::TIPO_NOTICIA)
                            ->required(),


                        /*
                         * EL TÍTULO PARA GOOGLE. Vacío = el título de arriba con
                         * « · La Casa del Pueblo». Ver Publicacion::tituloEnGoogle().
                         */
                        TextInput::make('titulo_seo')
                            ->label('Título en Google y en la pestaña')
                            ->maxLength(120)
                            ->placeholder('Encuentro comunitario en Tolome · La Casa del Pueblo')
                            ->live(onBlur: true)
                            ->helperText(fn (?string $state): string => 'Opcional. Completo y de hasta ~60 caracteres: Google corta lo que pasa de ahí. Vacío = el título de arriba con « · La Casa del Pueblo».'
                                .(filled($state) ? ' Llevas '.mb_strlen(trim($state)).'.' : '')),

                        CamposDeFicha::slug('Es la dirección pública.'),

                        CamposDeFicha::atajo(Publicacion::class),
                    ]),
            ],
        );
    }
}
