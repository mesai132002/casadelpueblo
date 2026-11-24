<?php

namespace App\Filament\Pages;

use App\Microsites\MicrositeContentResolver;
use App\Microsites\MicrositeRegistry;
use App\Models\ContenidoSitio;
use App\Models\Publicacion;
use App\Models\Sitio;
use App\Models\VersionContenido;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Schema;
use Illuminate\Support\Arr;
use App\Models\User;
use CasaDelPueblo\Sitio\Data\Catalogo;
use CasaDelPueblo\Sitio\Providers\SitioServiceProvider;
use Illuminate\Support\Facades\DB;

/**
 * «Contenido del sitio»: el editor de TODOS los textos del sitio (SOLO el
 * superadmin). Su hermana «Datos de la Casa» (DatosDeLaCasa, para el admin) es
 * esta misma pantalla filtrada a las claves `datos.*`: ver incluye().
 *
 * A la izquierda, el formulario que se genera SOLO a partir del manifiesto de
 * campos (lo que las directivas @ms* marcaron en los blades). A la derecha, la
 * vista previa del borrador en un iframe.
 *
 * DOS BOTONES Y NADA ENTRE MEDIAS:
 *   Guardar borrador  no cambia nada de lo que ve el público.
 *   Publicar          clona el borrador sobre la versión publicada y limpia la
 *                     caché. Es el único momento en que cambia el sitio.
 *
 * Sin circuito de aprobación: aquí edita y publica la misma persona.
 *
 * CADA PANTALLA GUARDA Y PUBLICA SOLO SUS CAMPOS. «Guardar» recorre campos() y
 * «Publicar» copia solo esas claves; así el admin, en «Datos de la Casa», no
 * puede publicar por accidente un texto a medias del superadmin, ni borrarlo.
 *
 * DÓNDE SE GUARDA CADA COSA
 * -------------------------
 * El estado del formulario vive en $data, en dos cajones:
 *
 *   $data['es'][clave]   textos: se traducirían si algún día hubiera idiomas.
 *   $data['_'][clave]    medios, enlaces y destinos: neutros al idioma, se
 *                        editan una sola vez.
 *
 * Las claves llevan puntos ("inicio.hero.titulo") y Filament usa el punto para
 * anidar estado, así que dentro del formulario se escriben con doble guion bajo
 * (ver claveSegura). Al guardar se deshace la sustitución.
 */
class EditarContenido extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-pencil-square';

    protected static ?string $navigationLabel = 'Contenido del sitio';

    protected static ?string $title = 'Contenido del sitio';

    protected static ?string $slug = 'contenido';

    protected static ?int $navigationSort = 10;

    protected static string|\UnitEnum|null $navigationGroup = 'Superadmin';

    /** Solo el superadmin cambia los textos y la forma del sitio. */
    public static function canAccess(): bool
    {
        $usuario = auth()->user();

        return $usuario instanceof User && $usuario->esSuperadmin();
    }

    /**
     * ¿Este campo del manifiesto se edita en ESTA pantalla? Aquí, todos.
     * DatosDeLaCasa lo restringe a los datos (`datos.*`).
     *
     * @param  array<string, mixed>  $campo
     */
    protected function incluye(array $campo): bool
    {
        return true;
    }

    protected string $view = 'filament.pages.editar-contenido';

    /** @var array<string, mixed> */
    public ?array $data = [];

    /** Página del manifiesto que se está editando (pestaña activa). */
    public string $pagina = 'inicio';

    /**
     * Los botones de alineación de cada texto (2026-10-30). El valor guardado
     * lo traduce a CSS MicrositeContentResolver::alineaciones().
     */
    private const ALINEACIONES = [
        'izquierda' => 'A la izquierda',
        'centro' => 'Centrado',
        'derecha' => 'A la derecha',
        'justificado' => 'Justificado',
        'diseno' => 'Como el diseño',
    ];

    public function mount(): void
    {
        /*
         * La pestaña activa es una propiedad de Livewire, y Filament solo pinta
         * la que coincide con su valor. Si 'inicio' no estuviera entre las
         * páginas del manifiesto —una plantilla que se renombra, un módulo
         * distinto—, el formulario saldría VACÍO y sin ningún error: se ven las
         * pestañas y debajo, nada. Se cae a la primera que haya.
         */
        $paginas = array_values(array_unique(array_column($this->campos(), 'page')));

        if ($paginas !== [] && ! in_array($this->pagina, $paginas, true)) {
            $this->pagina = (string) $paginas[0];
        }

        $this->form->fill($this->estadoDelBorrador());
    }

    /* =====================================================================
       El formulario
       ===================================================================== */

    public function form(Schema $schema): Schema
    {
        $porPagina = collect($this->campos())->groupBy('page');

        $pestanas = [];

        foreach ($porPagina as $pagina => $campos) {
            $pagina = (string) $pagina;
            $secciones = [];

            foreach (collect($campos)->groupBy('group') as $grupo => $delGrupo) {
                $secciones[] = Section::make($grupo)
                    ->collapsible()
                    ->collapsed()
                    /*
                     * ID PROPIO Y ESTABLE. Es lo que permite al puente abrir un
                     * apartado concreto: Filament escucha en cada sección un
                     * evento `expand-section` de ventana que lleva el id, y sin
                     * un id nuestro habría que adivinar el que genera él, que
                     * cambia entre versiones.
                     */
                    ->id($this->idDeGrupo($pagina, (string) $grupo))
                    ->schema($this->componentesDe($delGrupo->all()));
            }

            /*
             * La CLAVE de la pestaña es la clave de página del manifiesto
             * ('inicio', 'eventos', 'general'…), no su rótulo. Filament la
             * escribe tal cual en la propiedad `pagina`, así que es también lo
             * que se le pasa a previewUrl() para saber a qué dirección llevar
             * la vista previa. Con el rótulo, «Aviso de privacidad» tendría que
             * volver a traducirse a «privacidad» en algún sitio.
             */
            $pestanas[$pagina] = Tabs\Tab::make($this->nombreDePagina($pagina))
                ->schema($secciones);
        }

        return $schema
            ->components([
                Tabs::make('paginas')
                    /*
                     * LA PESTAÑA ACTIVA ES UNA PROPIEDAD DE LIVEWIRE, no un
                     * estado suelto de Alpine. Es la pieza que hace posible el
                     * punto 2 del encargo, y compra tres cosas de golpe:
                     *
                     *   · el servidor SABE qué página se está editando, así que
                     *     puede mandar la vista previa a esa misma página;
                     *   · el puente puede CAMBIAR de pestaña desde JavaScript
                     *     (un $wire.set) al pulsar un elemento de la vista
                     *     previa que vive en otra página;
                     *   · solo se pinta el formulario de la pestaña abierta, en
                     *     vez de los 190 campos a la vez.
                     *
                     * El estado de TODOS los campos sigue viviendo en $data y
                     * viajando en cada petición, así que «Guardar borrador»
                     * guarda el sitio entero, no solo la pestaña visible.
                     */
                    ->livewireProperty('pagina')
                    ->tabs($pestanas),
            ])
            ->statePath('data');
    }

    /**
     * Se llama solo cuando alguien cambia de pestaña.
     *
     * Manda la vista previa a la página que se acaba de abrir. Es la mitad
     * «panel → vista previa» del punto 2: al entrar en «Eventos», el marco de
     * al lado enseña /eventos, y no la portada.
     *
     * La dirección se calcula AQUÍ y se manda al navegador en el evento, en vez
     * de dejar que el blade la recalcule: el iframe lleva `wire:ignore` para que
     * Livewire no lo toque al repintar (si lo tocara, se recargaría en cada
     * tecleo), así que el único que puede cambiar su `src` es el JavaScript.
     */
    public function updatedPagina(): void
    {
        $this->dispatch('ms-ir-a-pagina', url: $this->urlDeVistaPrevia());
    }

    /**
     * Un componente por campo, según su tipo.
     *
     * REGLA QUE NO SE ROMPE: los campos de ESTRUCTURA —rótulos, botones,
     * etiquetas— son `plain` y salen como caja de texto simple. Solo la PROSA
     * lleva editor con formato. El motivo es concreto: al reescribir un titular
     * en un editor rico, se guarda HTML (negritas, restos de estilo pegados de
     * otro sitio) y ese HTML entra dentro del <h1>, pisando la tipografía que
     * fija la clase CSS. La tipografía de cada rótulo la manda SIEMPRE el CSS,
     * nunca el valor guardado.
     *
     * @param  array<int, array<string, mixed>>  $campos
     * @return array<int, Component>
     */
    private function componentesDe(array $campos): array
    {
        $componentes = [];

        foreach ($campos as $campo) {
            $clave = $this->rutaDeEstado($campo);
            $etiqueta = (string) ($campo['label'] ?? $campo['key']);
            $tipo = (string) ($campo['type'] ?? 'text');

            $componente = match ($tipo) {
                // Estructura: una caja de texto y nada más. Un titular no
                // necesita negritas; lo que necesita es que nadie le meta HTML.
                'plain', 'text' => TextInput::make($clave)->label($etiqueta),

                'textarea' => Textarea::make($clave)->label($etiqueta)->rows(3),

                /*
                 * UNA LISTA DE LONGITUD LIBRE (ronda 13).
                 *
                 * Es el único tipo de campo del manifiesto cuyo estado NO es un
                 * escalar: aquí llega y sale un array de cadenas, y las dos
                 * conversiones viven en persisteCampo() y estadoDelBorrador().
                 *
                 * UN REPETIDOR Y NO UN ÁREA DE TEXTO CON UN ELEMENTO POR
                 * RENGLÓN. El almacenamiento sí es eso —ver microsite_lista()—,
                 * pero quien edita no tiene por qué saberlo: con el repetidor,
                 * añadir es un botón, quitar es una papelera y reordenar es
                 * arrastrar. Con un área de texto, borrar un renglón de más
                 * borra un servicio sin que nada lo pregunte.
                 *
                 * `simple()` deja cada fila como una caja de texto suelta, sin
                 * el marco de una subficha: son rótulos de dos o tres palabras,
                 * igual que los once tipos de aliado.
                 */
                'lista' => Repeater::make($clave)
                    ->label($etiqueta)
                    ->addActionLabel('Añadir')
                    ->defaultItems(0)
                    ->reorderable()
                    ->collapsible(false)
                    ->simple(
                        TextInput::make('texto')
                            ->hiddenLabel()
                            ->maxLength(120),
                    )
                    ->helperText('Se pueden añadir, quitar y reordenar. Bórralos todos para volver a la lista de fábrica.')
                    ->columnSpanFull(),

                // Prosa: aquí sí, porque una negrita o un enlace dentro de un
                // párrafo aportan algo. El tipo lo decide el valor de fábrica
                // (ver FieldNaming::textType): si trae HTML, es prosa.
                'richtext' => RichEditor::make($clave)
                    ->label($etiqueta)
                    // Barra corta a propósito: lo que el sitio sabe pintar y
                    // nada más. Un botón que guarda algo que el saneador va a
                    // tirar es una promesa rota.
                    ->toolbarButtons(['bold', 'italic', 'link', 'bulletList', 'orderedList', 'blockquote']),

                /*
                 * IMAGEN. El orden de esta cadena importa y no es estético:
                 *
                 *   ->comprimir()   LO PRIMERO, siempre. Registra un
                 *                   afterStateUpdated, y Filament los ejecuta en
                 *                   el orden en que se declaran; puesto detrás
                 *                   de cualquier otro, comprimiría un archivo
                 *                   que ya se copió a su carpeta sin comprimir.
                 *   ->acceptedFileTypes()  la lista blanca, y NO ->image() a
                 *                   secas: `image/*` deja pasar SVG, que es
                 *                   texto ejecutable con extensión de imagen.
                 *   ->imageEditor() recortar, girar y encuadrar sin salir del
                 *                   panel. Es lo que evita descubrir el recorte
                 *                   cuando la página ya está publicada.
                 */
                'image' => FileUpload::make($clave)
                    ->comprimir()
                    ->label($etiqueta)
                    ->image()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->imageEditor()
                    ->openable()
                    // 96 px es el alto del recuadro de vista previa. Con la
                    // miniatura al lado, quien edita ve QUÉ imagen está puesta
                    // sin tener que abrirla ni fiarse del nombre del archivo.
                    ->imagePreviewHeight('96')
                    ->disk('public')
                    // En el servidor, a public/media/servidor/contenido: una
                    // carpeta que git ignora, para que lo subido allá no choque
                    // nunca con un `git pull` (ver App\Respaldo\RutaDeMedios).
                    ->directory(fn (): string => app()->environment('production') ? 'servidor/contenido' : 'contenido')
                    ->maxSize(4096)
                    ->helperText('JPG, PNG o WebP, hasta 4 MB. Se comprime sola al subirla. Quítala para volver a la imagen de fábrica del diseño.'),

                /*
                 * Enlace externo. NO se usa ->url(): esa regla exige una
                 * dirección http(s) completa y aquí también son válidos
                 * mailto: y tel:, que es como se enlaza un correo o un
                 * teléfono. Con ->url(), un mailto perfectamente correcto
                 * bloqueaba el guardado del formulario ENTERO, y el aviso salía
                 * en un campo que quien edita ni siquiera había abierto.
                 */
                'url' => TextInput::make($clave)
                    ->label($etiqueta)
                    ->rule('regex:/^(https?:\/\/|mailto:|tel:)/i')
                    ->validationMessages([
                        'regex' => 'La dirección tiene que empezar por https://, mailto: o tel:',
                    ])
                    ->helperText('Dirección completa: https://…, mailto:… o tel:…'),

                'publicacion' => Select::make($clave)
                    ->label($etiqueta)
                    ->options(fn (): array => Publicacion::query()
                        ->publicadas()
                        ->orderBy('titulo')
                        ->pluck('titulo', 'id')
                        ->all())
                    ->searchable()
                    ->placeholder('Sin publicación asignada'),

                'accion_tipo' => Select::make($clave)
                    ->label($etiqueta.' · a dónde lleva')
                    ->options([
                        'ninguno' => 'No enlaza a ninguna parte',
                        'publicacion' => 'A una publicación del sitio',
                        'url' => 'A una dirección externa',
                    ])
                    ->placeholder('Como estaba (se deduce del destino)'),

                'accion_pestana' => Checkbox::make($clave)->label($etiqueta),


                /*
                 * LA ALINEACIÓN DEL TEXTO DE ARRIBA (2026-10-30). Va justo
                 * debajo de su texto (ContentSchema::conAlineacion lo pone
                 * detrás). Cinco botones con icono; el último devuelve el
                 * texto a como lo diseñó la hoja y BORRA la fila (ver
                 * persisteCampo), porque un botón de opción no se puede
                 * desmarcar.
                 */
                'alinear' => ToggleButtons::make($clave)
                    ->label('Alineación')
                    ->options(self::ALINEACIONES)
                    ->icons([
                        'izquierda' => 'fi-o-align-start',
                        'centro' => 'fi-o-align-center',
                        'derecha' => 'fi-o-align-end',
                        'justificado' => 'fi-o-align-justify',
                        'diseno' => 'heroicon-o-arrow-uturn-left',
                    ])
                    ->tooltips(self::ALINEACIONES)
                    ->hiddenButtonLabels()
                    ->grouped(),

                /*
                 * Numérico. `numeric()` pone el teclado de números en el
                 * teléfono Y valida en el servidor; con solo `inputMode`, quien
                 * escribiera «primero» en el orden de un menú se enteraría en la
                 * página y no en el panel.
                 */
                'numero' => TextInput::make($clave)
                    ->label($etiqueta)
                    ->numeric()
                    ->step(1),

                default => TextInput::make($clave)->label($etiqueta),
            };

            /*
             * LA MARCA QUE ENGANCHA EL CAMPO CON LA VISTA PREVIA.
             *
             * `data-ms-clave` lleva la clave del manifiesto ("inicio.hero.titulo")
             * hasta el HTML del panel, que es la MISMA que el blade escribe en
             * `data-ms-field` en el sitio. Con las dos puestas, el puente puede
             * ir de un lado al otro sin ninguna tabla de traducción:
             *
             *   clic en la vista previa  →  se busca [data-ms-clave="…"] aquí
             *   foco en un campo de aquí →  se busca [data-ms-field="…"] allí
             *
             * Va en el CONTENEDOR del campo (`extraFieldWrapperAttributes`) y no
             * en el <input> (`extraAttributes`), y la diferencia importa: es el
             * contenedor lo que hay que traer a la vista y resaltar, y es el
             * único sitio que se pinta igual para una caja de texto, un editor
             * con formato, un subidor de imagen y una casilla. El <input> se
             * busca dentro cuando llega el momento de darle el foco.
             */
            $componentes[] = $componente->extraFieldWrapperAttributes([
                'data-ms-clave' => (string) $campo['key'],
            ]);
        }

        return $componentes;
    }

    /**
     * El id de HTML de un apartado del formulario.
     *
     * Tiene que ser estable entre recargas —el puente lo usa para abrir el
     * apartado que contiene un campo— y válido como id, así que se pasa por un
     * filtro que deja solo letras, números y guiones: los grupos se llaman
     * «Conócenos · Contacto», con acentos, espacios y un separador que no es
     * ninguna de las dos cosas.
     */
    private function idDeGrupo(string $pagina, string $grupo): string
    {
        $limpio = preg_replace('/[^a-z0-9]+/', '-', mb_strtolower($pagina.'-'.$grupo));

        return 'ms-grupo-'.trim((string) $limpio, '-');
    }

    /**
     * El mapa que usa el puente: clave del manifiesto => en qué pestaña vive.
     *
     * Se calcula en el servidor y se manda una sola vez al navegador. La
     * alternativa —buscar el campo en el DOM— no sirve: con la pestaña como
     * propiedad de Livewire, los campos de las pestañas cerradas NO ESTÁN en el
     * DOM, así que al pulsar en la vista previa un elemento de otra página no
     * habría nada que encontrar. Con el mapa, el puente sabe a qué pestaña
     * cambiar ANTES de ponerse a buscar.
     *
     * @return array<string, array{pagina: string, grupo: string}>
     */
    public function mapaDeCampos(): array
    {
        $mapa = [];

        foreach ($this->campos() as $campo) {
            $pagina = (string) ($campo['page'] ?? '');
            $grupo = (string) ($campo['group'] ?? '');

            $mapa[(string) $campo['key']] = [
                'pagina' => $pagina,
                'grupo' => $this->idDeGrupo($pagina, $grupo),
            ];
        }

        return $mapa;
    }

    /* =====================================================================
       Las acciones
       ===================================================================== */

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('guardar')
                ->label('Guardar borrador')
                ->icon('heroicon-o-bookmark')
                ->color('gray')
                ->action('guardarBorrador'),

            Action::make('publicar')
                ->label('Publicar')
                ->icon('heroicon-o-rocket-launch')
                ->requiresConfirmation()
                ->modalHeading('Publicar los cambios')
                ->modalDescription('El sitio público pasa a mostrar lo que ves en la vista previa. Se puede volver a publicar en cuanto se corrija algo.')
                ->modalSubmitActionLabel('Publicar ahora')
                ->action('publicar'),

            Action::make('vistaPrevia')
                ->label('Abrir la vista previa aparte')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->url(fn (): string => $this->urlDeVistaPrevia(), shouldOpenInNewTab: true),
        ];
    }

    /**
     * Guarda el estado del formulario en el BORRADOR.
     *
     * Va en una transacción porque son muchas filas y a medio guardar el
     * borrador quedaría incoherente: unos campos nuevos y otros viejos, sin que
     * nada lo indique.
     */
    public function guardarBorrador(): void
    {
        $sitio = $this->sitio();
        $borrador = VersionContenido::borradorDe($sitio);
        $estado = $this->form->getState();

        DB::transaction(function () use ($sitio, $borrador, $estado): void {
            foreach ($this->campos() as $campo) {
                $this->persisteCampo($sitio, $borrador, $campo, $estado);
            }
        });

        Notification::make()
            ->title('Borrador guardado')
            ->body('El sitio público no ha cambiado. Pulsa «Publicar» cuando quieras que se vea.')
            ->success()
            ->send();

        // La vista previa lee el borrador en vivo, así que basta con recargarla.
        $this->dispatch('ms-recargar-vista-previa');
    }

    /**
     * Publica: clona el borrador sobre la versión publicada y limpia la caché.
     *
     * Se copia FILA A FILA en vez de mover la versión de sitio porque el
     * borrador tiene que seguir existiendo después de publicar: quien publica
     * casi siempre sigue editando, y quedarse sin borrador le obligaría a
     * empezar de cero.
     */
    public function publicar(): void
    {
        $this->guardarBorrador();

        $sitio = $this->sitio();
        $borrador = VersionContenido::borradorDe($sitio);
        $claves = array_values(array_unique(array_map(
            static fn (array $campo): string => (string) $campo['key'],
            $this->campos(),
        )));

        DB::transaction(function () use ($sitio, $borrador, $claves): void {
            $publicada = VersionContenido::publicadaDe($sitio)
                ?? VersionContenido::create([
                    'sitio_id' => $sitio->getKey(),
                    'estado' => VersionContenido::ESTADO_PUBLICADA,
                ]);

            // Se vacía y se vuelve a llenar: si un campo se borró del borrador,
            // tiene que desaparecer también de lo publicado. Copiar solo lo que
            // hay dejaría el valor viejo en pie para siempre.
            ContenidoSitio::query()
                ->where('version_id', $publicada->getKey())
                ->whereIn('clave', $claves)
                ->delete();

            ContenidoSitio::query()
                ->where('version_id', $borrador->getKey())
                ->whereIn('clave', $claves)
                ->cursor()
                ->each(function (ContenidoSitio $fila) use ($publicada, $sitio): void {
                    ContenidoSitio::create([
                        'sitio_id' => $sitio->getKey(),
                        'version_id' => $publicada->getKey(),
                        // Recortado también aquí: publicar no puede ser la vía
                        // por la que un locale con relleno pase del borrador a
                        // lo publicado y reviva el fallo del §8.1.
                        'locale' => trim((string) $fila->locale),
                        'clave' => $fila->clave,
                        'valor' => $fila->valor,
                        'ruta_medio' => $fila->ruta_medio,
                    ]);
                });
        });

        // Sin esto, el público seguiría viendo lo anterior: el contenido
        // publicado se sirve de caché y solo se reconstruye aquí.
        MicrositeContentResolver::limpiarCache($sitio->getKey());

        Notification::make()
            ->title('Publicado')
            ->body('El sitio público ya muestra estos cambios.')
            ->success()
            ->send();
    }

    /* =====================================================================
       Piezas internas
       ===================================================================== */

    /**
     * Guarda un campo. Sin valor, la fila se BORRA en vez de guardarse vacía:
     * la ausencia de fila es lo que significa «usa el valor de fábrica del
     * blade», y una fila con cadena vacía dejaría el hueco en blanco en la
     * página para siempre.
     *
     * @param  array<string, mixed>  $campo
     * @param  array<string, mixed>  $estado
     */
    private function persisteCampo(Sitio $sitio, VersionContenido $version, array $campo, array $estado): void
    {
        $clave = (string) $campo['key'];
        $locale = $this->localeDe($campo);
        $valor = Arr::get($estado, $this->rutaDeEstado($campo));

        $esMedio = ($campo['type'] ?? '') === 'image';

        // El subidor de Filament devuelve un array de rutas; aquí solo hay una.
        if ($esMedio && is_array($valor)) {
            $valor = Arr::first($valor);
        }

        /*
         * UNA LISTA SE GUARDA COMO TEXTO, UN ELEMENTO POR RENGLÓN (ronda 13).
         *
         * El repetidor devuelve un array; la columna `valor` es texto y así lo
         * quiere todo lo que hay detrás —el respaldo la vuelca como texto, la
         * vista previa la lee como texto—. Ver microsite_lista(), que es la otra
         * mitad de esta conversión.
         *
         * SE TIRAN LOS RENGLONES EN BLANCO AQUÍ TAMBIÉN, y no solo al pintar:
         * una lista que se guarda con tres filas vacías ocupa una fila de la
         * base diciendo nada. Si al limpiarla no queda ninguna, el valor pasa a
         * ser cadena vacía y el bloque de abajo BORRA la fila — que es lo que
         * devuelve la lista de fábrica.
         */
        if (($campo['type'] ?? '') === 'lista') {
            $filas = is_array($valor) ? $valor : (preg_split('/\r\n|\r|\n/', (string) $valor) ?: []);
            $filas = array_map(static fn ($fila): string => trim((string) $fila), $filas);
            $filas = array_values(array_filter($filas, static fn (string $fila): bool => $fila !== ''));

            $valor = implode("\n", $filas);
        }

        // «Como el diseño» es la ausencia de alineación: se borra la fila.
        if (($campo['type'] ?? '') === 'alinear'
            && ($valor === 'diseno' || ! array_key_exists((string) $valor, self::ALINEACIONES))) {
            $valor = '';
        }

        if ($valor === null || $valor === '' || $valor === false) {
            ContenidoSitio::query()
                ->where('version_id', $version->getKey())
                ->where('locale', $locale)
                ->where('clave', $clave)
                ->delete();

            return;
        }

        if ($valor === true) {
            $valor = '1';
        }

        ContenidoSitio::updateOrCreate(
            [
                'version_id' => $version->getKey(),
                'locale' => $locale,
                'clave' => $clave,
            ],
            [
                'sitio_id' => $sitio->getKey(),
                'valor' => $esMedio ? null : (string) $valor,
                'ruta_medio' => $esMedio ? (string) $valor : null,
            ],
        );
    }

    /**
     * El estado inicial del formulario: lo guardado en el borrador, y donde no
     * haya nada, el valor de fábrica del manifiesto.
     *
     * Se rellena con el valor de fábrica —en vez de dejar el campo vacío— para
     * que quien edita vea SIEMPRE lo que la página está mostrando, y no una caja
     * en blanco que le haga creer que ahí no dice nada.
     *
     * @return array<string, mixed>
     */
    private function estadoDelBorrador(): array
    {
        $sitio = Sitio::actual();
        $guardado = [];

        if ($sitio) {
            /*
             * LA CLAVE DE ESTE ÍNDICE SE ARMA EN PHP, Y AHÍ ESTUVO EL FALLO
             * MÁS CARO DEL PROYECTO.
             *
             * `locale` era `char(5)`, que en PostgreSQL rellena con espacios:
             * la fila volvía con 'es   ' y aquí abajo se busca por 'es', así
             * que el índice NUNCA coincidía. El formulario se llenaba siempre
             * con los valores de fábrica —sin error, sin aviso— y, como
             * «Publicar» guarda el formulario entero y lo clona encima de lo
             * publicado, cada publicación borraba el contenido editado.
             *
             * La columna ya es `varchar` y el modelo recorta al leer, así que
             * esto vuelve a coincidir por tres motivos independientes. El
             * `trim` explícito es el tercero, y se queda: el que arma una
             * clave compuesta en PHP es quien tiene que garantizar que sus dos
             * mitades se escriban igual en los dos sitios.
             *
             * Hay prueba que lo vigila (EditorDeContenidoTest).
             */
            $guardado = ContenidoSitio::query()
                ->where('version_id', VersionContenido::borradorDe($sitio)->getKey())
                ->get(['locale', 'clave', 'valor', 'ruta_medio'])
                ->mapWithKeys(fn (ContenidoSitio $fila): array => [
                    trim((string) $fila->locale).'|'.$fila->clave => $fila->ruta_medio ?? $fila->valor,
                ])
                ->all();
        }

        $estado = [];

        foreach ($this->campos() as $campo) {
            $locale = $this->localeDe($campo);
            $clave = (string) $campo['key'];
            $tipo = (string) ($campo['type'] ?? 'text');

            $valor = $guardado[$locale.'|'.$clave] ?? null;

            if ($valor === null) {
                $valor = match ($tipo) {
                    'image' => (string) ($campo['default_asset'] ?? '') !== '' ? null : null,
                    'accion_pestana' => ((string) ($campo['default'] ?? '')) === '1',
                    default => (string) ($campo['default'] ?? ''),
                };
            } elseif ($tipo === 'accion_pestana') {
                $valor = $valor === '1';
            }

            /*
             * UNA LISTA VUELVE AL FORMULARIO COMO ARRAY (ronda 13).
             *
             * Se parte tanto lo guardado como el valor de fábrica, porque el
             * repetidor tiene que nacer con las filas puestas: quien abre el
             * apartado ve los diez servicios que la página está enseñando, no
             * un repetidor vacío que le haga creer que ahí no hay nada.
             *
             * Y ES LO QUE HACE QUE «BORRARLOS TODOS» FUNCIONE: el formulario
             * manda un array vacío, persisteCampo() borra la fila, y la
             * ausencia de fila vuelve a significar «la lista de fábrica».
             */
            if ($tipo === 'lista') {
                $filas = preg_split('/\r\n|\r|\n/', (string) $valor) ?: [];
                $filas = array_map(static fn ($fila): string => trim((string) $fila), $filas);

                $valor = array_values(array_filter($filas, static fn (string $fila): bool => $fila !== ''));
            }

            Arr::set($estado, $this->rutaDeEstado($campo), $valor);
        }

        return $estado;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function campos(): array
    {
        return array_values(array_filter(
            app(MicrositeRegistry::class)->fields(SitioServiceProvider::CLAVE),
            fn (array $campo): bool => $this->incluye($campo),
        ));
    }

    /**
     * Cajón del estado: 'es' para los textos, '_' para lo neutro al idioma.
     *
     * @param  array<string, mixed>  $campo
     */
    private function localeDe(array $campo): string
    {
        $neutro = ! empty($campo['neutral'])
            || in_array($campo['type'] ?? '', ['image', 'url', 'publicacion', 'accion_tipo', 'accion_pestana'], true);

        return $neutro ? MicrositeContentResolver::MEDIA_LOCALE : MicrositeContentResolver::LOCALE;
    }

    /**
     * @param  array<string, mixed>  $campo
     */
    private function rutaDeEstado(array $campo): string
    {
        return $this->localeDe($campo).'.'.$this->claveSegura((string) $campo['key']);
    }

    /**
     * Las claves llevan puntos y Filament usa el punto para anidar el estado.
     * Sin esta sustitución, "inicio.hero.titulo" crearía tres niveles de array
     * y el valor no volvería nunca al campo del que salió.
     */
    private function claveSegura(string $clave): string
    {
        return str_replace('.', '__', $clave);
    }

    /**
     * El nombre de una pestaña.
     *
     * La clave de página sale del primer tramo de la clave del campo
     * ("metodologia.paso.medir" → "metodologia"), así que va sin acentos ni
     * espacios: eso está bien para una clave y mal para un rótulo.
     *
     * La traducción vive en el MÓDULO (Catalogo::nombreDePagina) y no aquí, para
     * que el nombre de una página se escriba en un solo sitio: el mismo que usa
     * el manifiesto para titular sus grupos. Con dos listas, tarde o temprano el
     * panel enseña «Conócenos» en la pestaña y «Conocenos» en el grupo.
     */
    private function nombreDePagina(string $pagina): string
    {
        return Catalogo::nombreDePagina($pagina);
    }

    /**
     * La fila del sitio, creándola si hiciera falta.
     *
     * Aquí SÍ se crea al vuelo, al revés que en Sitio::actual(): esto solo corre
     * cuando alguien con sesión pulsa un botón del panel, no al atender a un
     * visitante.
     */
    private function sitio(): Sitio
    {
        $sitio = Sitio::actual();

        if ($sitio) {
            return $sitio;
        }

        $sitio = Sitio::create([
            'nombre' => 'La Casa del Pueblo',
            'slug' => 'casadelpueblo',
            'clave' => Sitio::CLAVE,
            'activo' => true,
        ]);

        Sitio::olvidar();

        return $sitio;
    }

    /**
     * URL firmada y temporal de la vista previa. La firma la calcula el módulo,
     * que es quien conoce sus rutas.
     */
    public function urlDeVistaPrevia(): string
    {
        return app(MicrositeRegistry::class)
            ->previewUrl(SitioServiceProvider::CLAVE, $this->pagina) ?? url('/');
    }
}
