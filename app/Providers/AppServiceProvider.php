<?php

namespace App\Providers;

use App\Archivos\Compresor;
use App\Microsites\MicrositeContentResolver;
use App\Microsites\MicrositeRegistry;
use App\Archivos\DiscoEnLaBase;
use App\Respaldo\RutaDeMedios;
use Filament\Forms\Components\BaseFileUpload;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use League\Flysystem\Filesystem;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Singletons para que el proveedor del módulo se registre en el mismo
        // registro y el resolutor mantenga su estado durante toda la petición.
        $this->app->singleton(MicrositeRegistry::class);
        $this->app->singleton(MicrositeContentResolver::class);
    }

    public function boot(): void
    {
        $this->limitesDePeticiones();
        $this->directivasDeContenido();
        $this->compresionDeArchivos();
        $this->esquemaSeguro();
        $this->subidasDelServidor();
        $this->discoEnLaBase();
    }

    /**
     * El driver `base` de los discos: los archivos en la tabla `archivos`
     * (App\Archivos\DiscoEnLaBase). Lo usa el disco `public`
     * (config/filesystems.php), que es donde cae todo lo que se sube en el
     * panel: así la laptop y el servidor, que comparten la base, ven las
     * mismas imágenes.
     */
    private function discoEnLaBase(): void
    {
        Storage::extend('base', function ($app, array $config): FilesystemAdapter {
            $adaptador = new DiscoEnLaBase((string) ($config['url'] ?? '/media'));

            return new FilesystemAdapter(new Filesystem($adaptador, $config), $adaptador, $config);
        });
    }

    /**
     * Lo que se sube con medialibrary EN EL SERVIDOR se marca `origen=servidor`
     * antes de guardarse, y App\Respaldo\RutaDeMedios lo manda por eso a
     * public/media/servidor/{id}/: una carpeta que git ignora, para que los
     * archivos subidos allá nunca choquen con un `git pull`.
     *
     * Se marca en `creating` porque medialibrary guarda la fila ANTES de copiar
     * el archivo, y la carpeta se decide con la fila ya guardada.
     *
     * El mismo criterio, para las imágenes del editor de contenido, está en
     * EditarContenido (->directory()).
     */
    private function subidasDelServidor(): void
    {
        if (! $this->app->environment('production')) {
            return;
        }

        Media::creating(function (Media $medio): void {
            if (! $medio->hasCustomProperty('origen')) {
                $medio->setCustomProperty('origen', RutaDeMedios::ORIGEN_SERVIDOR);
            }
        });
    }

    /**
     * En producción con APP_URL en https, TODA dirección que arme Laravel sale
     * en https (route(), url(), module_asset(), los formularios del panel).
     *
     * POR QUÉ HACE FALTA si public/.htaccess ya manda todo a https: Laravel
     * deduce el esquema de la petición que le llega, y si algún día hay un
     * proxy delante que termina el certificado (Cloudflare, el de un cPanel),
     * a PHP le llega http aunque el visitante esté en https. Sin esto, las
     * hojas de estilo y los guiones saldrían en http:// y el navegador los
     * bloquearía por contenido mixto — la misma familia de fallo que dejó sin
     * imágenes la primera versión publicada (ver config/filesystems.php).
     *
     * Solo actúa en producción: en local Herd sirve http://casadelpueblo.test y
     * las pruebas tampoco lo necesitan.
     */
    private function esquemaSeguro(): void
    {
        if ($this->app->environment('production') && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }

    /**
     * `->comprimir()` para cualquier campo de subida del panel (punto 5 del
     * encargo de la tercera ronda).
     *
     * Se declara como MACRO y no como una clase de campo propia porque los
     * subidores del panel son de dos familias distintas —FileUpload (disco
     * público) y SpatieMediaLibraryFileUpload (colecciones de medialibrary)— y
     * las dos heredan de BaseFileUpload. Un macro ahí las cubre a las dos sin
     * envolver ni sustituir ninguna.
     *
     * DÓNDE SE PONE EN LA CADENA: LO PRIMERO, justo después de ->make(). El
     * macro registra un `afterStateUpdated`, y Filament los ejecuta en el orden
     * en que se declararon; el campo de imagen del editor de contenido ya trae
     * el suyo. Puesto detrás, comprimiría un temporal que ya se copió sin
     * comprimir.
     *
     * Ver App\Archivos\Compresor para el detalle de qué se comprime y cómo.
     */
    private function compresionDeArchivos(): void
    {
        BaseFileUpload::macro('comprimir', function (): BaseFileUpload {
            /** @var BaseFileUpload $this */
            return Compresor::engancharA($this);
        });
    }

    /**
     * Las siete directivas que vuelven editable un elemento del blade.
     *
     * Son el corazón del asunto y lo que el jefe va a usar todos los días sin
     * saberlo. Marcar un elemento con una de ellas hace DOS cosas a la vez: lo
     * declara editable (lo descubre el escáner BladeSchema y aparece en el
     * panel) y lo renderiza con su valor guardado o con su valor de fábrica.
     *
     *   @msText   Texto EN LÍNEA: titulares, botones, cintillos. HTML de formato
     *             saneado y con los bloques aplanados, para que un párrafo
     *             pegado por error no rompa el tamaño del titular.
     *
     *   @msHtml   Contenido de BLOQUE: prosa, listas, cita.
     *
     *   @msPlain  Texto escapado, sin HTML. Para atributos (alt, aria-label) y
     *             para lo que va dentro de un <script>.
     *
     *   @msMedia  Dirección de una imagen o un video.
     *
     *   @msLink   href de un enlace EXTERNO. Los internos no se marcan.
     *
     *   @msPublicacion  href a una publicación del propio sitio, o NADA.
     *
     *   @msAccion Elemento clicable cuyo destino se configura en el panel.
     *
     * CUIDADO AL MENCIONARLAS EN UN COMENTARIO: Blade compila las directivas
     * también dentro de los comentarios de los blades, y una suelta sin
     * argumentos revienta con ArgumentCountError. Para nombrarlas en un blade se
     * escriben con doble arroba o dentro de @ verbatim.
     */
    private function directivasDeContenido(): void
    {
        Blade::directive('msText', fn (string $expresion): string => "<?php echo microsite_text($expresion); ?>");
        Blade::directive('msHtml', fn (string $expresion): string => "<?php echo microsite_html($expresion); ?>");
        Blade::directive('msPlain', fn (string $expresion): string => "<?php echo e(microsite_plain($expresion)); ?>");
        Blade::directive('msMedia', fn (string $expresion): string => "<?php echo e(microsite_media($expresion)); ?>");
        Blade::directive('msLink', fn (string $expresion): string => "<?php echo e(microsite_url($expresion)); ?>");
        Blade::directive('msPublicacion', fn (string $expresion): string => "<?php echo microsite_publicacion_href($expresion); ?>");
        Blade::directive('msAccion', fn (string $expresion): string => "<?php echo microsite_accion($expresion); ?>");
    }

    /**
     * Topes de peticiones por IP.
     *
     *  publico   Las páginas del sitio. El contenido está cacheado, pero eso
     *            abarata cada página, no limita CUÁNTAS se piden. 300/min es
     *            holgado para un visitante real y deja margen para varias
     *            personas tras un mismo NAT, y corta en seco a una IP abusiva.
     *  assets    CSS, JS e imágenes del módulo: baratos en CPU y pesados en
     *            ancho de banda. Tope alto porque la primera carga de una página
     *            pide muchos; con la caché de un año, las visitas siguientes casi
     *            no vuelven a pedirlos.
     *  formulario Diagnóstico y suscripción. Bajo a propósito: cada envío
     *            escribe en la base y manda un correo, y es la puerta por la que
     *            entra el spam.
     */
    private function limitesDePeticiones(): void
    {
        RateLimiter::for('publico', fn (Request $peticion): Limit => Limit::perMinute(300)->by($peticion->ip()));

        RateLimiter::for('assets', fn (Request $peticion): Limit => Limit::perMinute(600)->by($peticion->ip()));

        RateLimiter::for('formulario', fn (Request $peticion): Limit => Limit::perMinute(5)
            ->by($peticion->ip())
            ->response(fn (Request $peticion, array $cabeceras) => response(
                'Demasiados envíos seguidos. Espera un minuto e inténtalo de nuevo.',
                429,
                $cabeceras,
            )));
    }
}
