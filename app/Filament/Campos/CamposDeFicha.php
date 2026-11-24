<?php

namespace App\Filament\Campos;

use App\Contenido\CuerpoRico;
use App\Http\Controllers\AtajoController;
use App\Models\Diapositiva;
use App\Models\Publicacion;
use App\Models\TipoPublicacion;
use App\Respaldo\ArchivosHuerfanos;
use CasaDelPueblo\Sitio\Cms\ContentSchema;
use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
// `Schema` ya es la fachada de la base (Schema::hasColumn, más abajo): el
// esquema del formulario de Filament entra con otro nombre.
use Filament\Schemas\Schema as FormSchema;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Js;
use Illuminate\Support\Str;

/**
 * LOS CAMPOS DE LAS FICHAS DEL PANEL (hoy, las noticias y actividades). Viven
 * aquí y no en su formulario para que una ficha nueva los reciba iguales.
 *
 *   slug()        la dirección, con ✨ para sacarla otra vez del título. Se
 *                 limpia sola al salir del campo (minúsculas, sin acentos ni
 *                 espacios). LA DIRECCIÓN VIEJA SIGUE FUNCIONANDO: la ficha la
 *                 redirige a la nueva (EsFichaPublica).
 *   atajo()       el enlace corto, a todo lo ancho y con ✨. Único entre las
 *                 fichas y nunca el nombre de una página del sitio.
 *   cuerpo()      el editor con «Bloques» (imagen, botón de contacto) y
 *                 «{{ }} Vínculos» (WhatsApp, correo, Facebook).
 *   compartir()   la acción «Compartir» de las tablas y de las pantallas de
 *                 edición: copia el enlace (el corto si lo hay).
 */
class CamposDeFicha
{
    private const FORMA_DE_SLUG = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    /**
     * Los primeros tramos de todas las rutas GET del sitio (admin,
     * publicaciones, eventos, media, sitemap.xml…): un atajo no puede ser uno.
     *
     * @return array<int, string>
     */
    public static function tramosReservados(): array
    {
        $tramos = ['admin', 'livewire', 'media', 'storage', 'vista-previa', 'module-assets', 'descargas', 'up'];

        foreach (Route::getRoutes() as $ruta) {
            $tramo = explode('/', trim($ruta->uri(), '/'))[0] ?? '';

            if ($tramo !== '' && ! str_starts_with($tramo, '{')) {
                $tramos[] = $tramo;
            }
        }

        return array_values(array_unique($tramos));
    }

    /**
     * LA DIRECCIÓN (slug).
     *
     * «Antes me daba errores tratar de corregir un Título: al no haber
     * correspondencia, daba error.» Tres cosas lo resuelven:
     *
     *   · ✨ la vuelve a sacar del título, ya limpia;
     *   · al salir del campo se limpia sola (un espacio o un acento en la
     *     dirección hacían una ficha inalcanzable);
     *   · la dirección de antes NO se pierde: se apunta en `slugs_anteriores`
     *     y la ficha vieja redirige a la nueva.
     */
    public static function slug(string $ayuda = ''): TextInput
    {
        return TextInput::make('slug')
            ->label('Dirección (slug)')
            ->required()
            ->unique(ignoreRecord: true)
            ->maxLength(200)
            ->regex(self::FORMA_DE_SLUG)
            ->live(onBlur: true)
            ->afterStateUpdated(function (?string $state, Set $set): void {
                $limpio = Str::slug((string) $state);

                if ($limpio !== (string) $state) {
                    $set('slug', $limpio);
                }
            })
            ->suffixAction(
                Action::make('slugDelTitulo')
                    ->icon('heroicon-o-sparkles')
                    ->tooltip('Sacarla otra vez del título')
                    ->action(function (Get $get, Set $set): void {
                        $set('slug', Str::slug((string) $get('titulo')));
                    }),
            )
            ->validationMessages([
                'regex' => 'Solo minúsculas, números y guiones, sin acentos ni espacios: «jornada-informativa-2026».',
                'unique' => 'Otra ficha ya usa esa dirección.',
            ])
            ->helperText(trim($ayuda.' Si la cambias, la dirección de antes sigue funcionando: lleva a la nueva.'))
            ->columnSpanFull();
    }

    /**
     * EL ENLACE CORTO: <dominio>/<atajo> → esta ficha (AtajoController). A
     * todo lo ancho, con solo el dominio delante.
     *
     * @param  class-string<Model>  $modelo  El de este formulario, para no
     *                                        chocar consigo mismo.
     */
    public static function atajo(string $modelo): TextInput
    {
        return TextInput::make('atajo')
            ->label('Enlace corto')
            ->prefix(fn (): string => (parse_url(url('/'), PHP_URL_HOST) ?: 'sitio').'/')
            ->maxLength(80)
            ->nullable()
            // Vacío se guarda como NULL, nunca como '': la columna es única y
            // dos fichas sin atajo chocarían con dos cadenas vacías.
            ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? trim($state) : null)
            ->regex(self::FORMA_DE_SLUG)
            ->rule(static function (?Model $record) use ($modelo): \Closure {
                return static function (string $atributo, mixed $valor, \Closure $falla) use ($record, $modelo): void {
                    $valor = (string) $valor;

                    if ($valor === '') {
                        return;
                    }

                    if (in_array($valor, self::tramosReservados(), true)) {
                        $falla('Ese enlace ya es una página del sitio. Elige otro.');

                        return;
                    }

                    $propia = (new $modelo)->getTable();

                    // Sin la columna, un aviso en el campo y no un error 500.
                    if (! Schema::hasColumn($propia, 'atajo')) {
                        $falla('A la base le faltan las columnas nuevas: corre «php artisan migrate» y vuelve a guardar.');

                        return;
                    }

                    foreach (AtajoController::MODELOS as $claseDeFicha) {
                        $tabla = (new $claseDeFicha)->getTable();

                        if (! Schema::hasColumn($tabla, 'atajo')) {
                            continue;
                        }

                        $consulta = DB::table($tabla)->where('atajo', $valor);

                        if ($tabla === $propia && $record?->exists) {
                            $consulta->where('id', '!=', $record->getKey());
                        }

                        if ($consulta->exists()) {
                            $falla('Otra noticia o actividad ya usa ese enlace corto.');

                            return;
                        }
                    }
                };
            })
            ->validationMessages([
                'regex' => 'Solo minúsculas, números y guiones, sin acentos ni espacios: «encuentro-tolome».',
            ])
            ->suffixAction(
                Action::make('sugerirAtajo')
                    ->icon('heroicon-o-sparkles')
                    ->tooltip('Sugerir uno a partir del título')
                    ->action(function (Get $get, Set $set): void {
                        $palabras = array_slice(array_filter(
                            explode('-', Str::slug((string) $get('titulo'))),
                            static fn (string $palabra): bool => mb_strlen($palabra) > 2,
                        ), 0, 4);

                        $set('atajo', implode('-', $palabras));
                    }),
            )
            ->helperText('Opcional. Más corto que la dirección completa, para compartir: «<dominio>/encuentro-tolome». Funciona en cuanto la ficha está publicada. ✨ sugiere uno con el título.')
            ->columnSpanFull();
    }

    /**
     * EL CUERPO, CON IMÁGENES, BOTONES Y VÍNCULOS. Lo pinta y lo SANEA
     * App\Contenido\CuerpoRico (cuerpoHtml() de cada modelo).
     *
     * @param  bool  $conTitulares  false en los bloques de texto de la ficha de
     *                              producto, donde un h2 rompería la jerarquía.
     */
    public static function cuerpo(string $nombre, string $etiqueta, string $ayuda, bool $conTitulares = true): RichEditor
    {
        return RichEditor::make($nombre)
            ->label($etiqueta)
            ->toolbarButtons([
                ['bold', 'italic', 'link'],
                $conTitulares ? ['h2', 'h3', 'blockquote'] : ['h3', 'blockquote'],
                // 2026-10-30: alinear el párrafo o el titular donde está el
                // cursor. Se guarda como style="text-align: …", que CuerpoRico
                // deja pasar al sanear.
                ['alignStart', 'alignCenter', 'alignEnd', 'alignJustify'],
                ['bulletList', 'orderedList'],
                ['customBlocks', 'mergeTags'],
                ['undo', 'redo'],
            ])
            ->customBlocks(CuerpoRico::BLOQUES)
            ->mergeTags(CuerpoRico::etiquetasDeVinculos())
            ->helperText(trim($ayuda.' «Bloques» mete una imagen o un botón de contacto donde está el cursor; las llaves {{ … }} insertan el WhatsApp, el correo o el Facebook como texto, con lo que diga «Datos de la Casa».'))
            ->columnSpanFull();
    }

    /**
     * LA EDICIÓN EN DOS COLUMNAS (2026-11-12).
     *
     * «Prefiero tener el texto principal en una parte y los textos pequeños en
     * la otra (imagen, ajustes rápidos, datos de la ficha, estado): tengo que
     * bajar mucho para encontrar un campo.»
     *
     *   izquierda (2/3)  lo que se escribe: título, resumen y el cuerpo
     *   derecha   (1/3)  lo que se ajusta: estado, imagen, fechas, datos de la
     *                    tarjeta, dirección y enlace corto
     *
     * Por debajo de 1 024 px (`lg` de Filament) las dos columnas se apilan: la
     * de la izquierda primero. El resto del panel no cambia.
     *
     * Las secciones de la derecha se pueden plegar (la flecha de su título)
     * para dejar a la vista solo lo que se está tocando; salen abiertas.
     *
     * @param  array<int, \Filament\Schemas\Components\Component>  $principal
     * @param  array<int, \Filament\Schemas\Components\Component>  $lateral
     */
    public static function enDosColumnas(FormSchema $schema, array $principal, array $lateral): FormSchema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                Group::make($principal)->columnSpan(['default' => 1, 'lg' => 2]),
                Group::make($lateral)->columnSpan(['default' => 1, 'lg' => 1]),
            ]);
    }


    /**
     * El «+» del desplegable «Tipo» de publicación: crea el tipo en su tabla de
     * siempre (la de panel → Tipos de publicación), con la clave sacada del
     * nombre, igual que allí. Si ya hay uno con ese nombre, elige ése.
     */
    public static function tipoDePublicacionNuevo(Select $select): Select
    {
        return $select
            ->createOptionForm([
                TextInput::make('nombre')
                    ->label('Nombre del tipo')
                    ->required()
                    ->maxLength(80)
                    ->placeholder('Feria comunitaria')
                    ->helperText('Es lo que se lee en el sitio y en los filtros de /noticias. Se renombra en panel → Noticias y actividades → Tipos.'),
            ])
            ->createOptionModalHeading('Nuevo tipo')
            ->createOptionUsing(function (array $data): string {
                $nombre = trim((string) $data['nombre']);

                foreach (TipoPublicacion::lista() as $clave => $etiqueta) {
                    if (Str::lower(Str::ascii($etiqueta)) === Str::lower(Str::ascii($nombre))) {
                        return (string) $clave;
                    }
                }

                $base = Str::slug($nombre) ?: 'tipo';
                $clave = $base;

                for ($n = 2; TipoPublicacion::query()->where('clave', $clave)->exists(); $n++) {
                    $clave = $base.'-'.$n;
                }

                // Si la tabla estaba vacía, el sitio enseñaba los cinco de
                // fábrica sin tenerlos guardados: se guardan primero, para que
                // crear uno no los haga desaparecer de la lista.
                if (! TipoPublicacion::query()->exists()) {
                    $orden = 0;
                    foreach (Publicacion::TIPOS_DE_FABRICA as $claveDeFabrica => $nombreDeFabrica) {
                        TipoPublicacion::query()->create(['clave' => $claveDeFabrica, 'nombre' => $nombreDeFabrica, 'orden' => $orden++]);
                    }
                }

                TipoPublicacion::query()->create([
                    'clave' => $clave,
                    'nombre' => $nombre,
                    'orden' => (int) TipoPublicacion::query()->max('orden') + 1,
                ]);

                TipoPublicacion::olvidar();

                return $clave;
            });
    }


    /**
     * EL AVISO DE «BORRAR»: qué se va con la ficha y quién la enlaza. Que
     * borrar no deje basura ni enlaces rotos sin avisar.
     *
     *   · LO QUE SE BORRA: la ficha, sus imágenes y archivos (Spatie), y las
     *     imágenes de su cuerpo que nada más usa (BorraSusArchivos). Su dirección
     *     y su enlace corto dejan de funcionar.
     *   · QUIÉN LA ENLAZA: lo que deja de llevar a ella. No se rompe nada —un
     *     botón o un enlace a una ficha que ya no existe no se pinta—, pero si
     *     se va a REHACER, la nueva tendrá otro número y hay que volver a
     *     elegirla en esos sitios.
     */
    public static function avisoAlBorrar(Model $registro): string
    {
        $archivos = method_exists($registro, 'media') ? $registro->media()->count() : 0;
        $delCuerpo = count(ArchivosHuerfanos::exclusivosDe($registro));

        $partes = ['Se borra PARA SIEMPRE (no hay papelera): la ficha'];

        if ($archivos > 0) {
            $partes[] = $archivos === 1 ? 'su imagen o archivo' : "sus {$archivos} imágenes o archivos";
        }

        if ($delCuerpo > 0) {
            $partes[] = $delCuerpo === 1 ? '1 imagen de su cuerpo que nada más usa' : "{$delCuerpo} imágenes de su cuerpo que nada más usa";
        }

        $texto = self::enumera($partes).'.';

        if (in_array('slug', $registro->getFillable(), true)) {
            $texto .= ' Su dirección y su enlace corto dejan de funcionar.';
        }

        $enlaces = self::quienEnlazaA($registro);

        if ($enlaces !== []) {
            $texto .= ' La enlazan, y dejarán de llevar a ella: '.self::enumera(array_slice($enlaces, 0, 6))
                .(count($enlaces) > 6 ? ' y '.(count($enlaces) - 6).' más' : '').'.'
                .' Si la vas a rehacer, vuelve a elegir la nueva ahí.';
        }

        return $texto;
    }

    /** El aviso de «Borrar seleccionados», que no sabe de qué fichas se trata. */
    public static function avisoAlBorrarVarias(): string
    {
        return 'Se borran PARA SIEMPRE (no hay papelera), con sus imágenes, sus archivos y las imágenes de su cuerpo que nada más usa. '
            .'Lo que las enlazaba (imágenes del carrusel, enlaces de «Contenido del sitio») deja de llevar a ellas. '
            .'Para ver qué enlaza a cada una, bórralas de una en una desde su ficha.';
    }

    /**
     * Lo que apunta a esta ficha desde otra parte, en palabras de quien edita.
     *
     * @return array<int, string>
     */
    public static function quienEnlazaA(Model $registro): array
    {
        $id = $registro->getKey();
        $enlaces = [];

        if ($registro instanceof Publicacion) {
            foreach (Diapositiva::query()->where('destino_tipo', Diapositiva::DESTINO_NOTICIA)->where('destino_valor', (string) $id)->pluck('titulo') as $titulo) {
                $enlaces[] = "la imagen del carrusel «{$titulo}»";
            }

            $campos = collect(ContentSchema::fields())->where('type', 'publicacion')->keyBy('key');

            if ($campos->isNotEmpty() && Schema::hasTable('contenidos_sitio')) {
                $claves = DB::table('contenidos_sitio')
                    ->whereIn('clave', $campos->keys()->all())
                    ->where('valor', (string) $id)
                    ->distinct()
                    ->pluck('clave');

                foreach ($claves as $clave) {
                    $campo = $campos->get($clave);
                    $enlaces[] = '«'.trim(($campo['group'] ?? '').' · '.($campo['label'] ?? $clave), ' ·').'» en Contenido del sitio';
                }
            }
        }


        return $enlaces;
    }

    /** «a», «a y b», «a, b y c». @param  array<int, string>  $partes */
    private static function enumera(array $partes): string
    {
        if (count($partes) <= 1) {
            return (string) ($partes[0] ?? '');
        }

        return implode(', ', array_slice($partes, 0, -1)).' y '.end($partes);
    }

    /**
     * «COMPARTIR»: copia el enlace de la ficha —el CORTO si tiene uno—. Solo
     * sale cuando la ficha está visible: compartir un borrador es mandar a
     * alguien a un 404. En el teléfono abre el menú de compartir del aparato;
     * en una página http (la laptop) enseña el enlace para copiarlo.
     */
    public static function compartir(): Action
    {
        return Action::make('compartir')
            ->label('Compartir')
            ->icon('heroicon-o-share')
            ->color('gray')
            ->visible(fn (Model $record): bool => method_exists($record, 'estaEnElSitio') && $record->estaEnElSitio())
            ->alpineClickHandler(fn (Model $record): string => self::guionDeCompartir($record->enlaceParaCompartir(), (string) $record->titulo));
    }

    /**
     * El guion del botón. El enlace y el título van por Js::from(): nunca se
     * pegan a mano en el código que corre en el navegador.
     */
    public static function guionDeCompartir(string $enlace, string $titulo): string
    {
        $url = Js::from($enlace)->toHtml();
        $texto = Js::from($titulo)->toHtml();

        return <<<JS
            (function () {
                var url = {$url};
                var avisa = function () {
                    if (window.FilamentNotification) {
                        new window.FilamentNotification().title('Enlace copiado').body(url).success().send();
                    }
                };
                var mano = function () { window.prompt('Copia el enlace:', url); };

                if (navigator.share && window.matchMedia('(max-width: 900px)').matches) {
                    navigator.share({ title: {$texto}, url: url }).catch(function () {});
                } else if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(url).then(avisa, mano);
                } else {
                    mano();
                }
            })()
            JS;
    }
}
