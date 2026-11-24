<?php

namespace App\Microsites;

use App\Models\ContenidoSitio;
use App\Models\Publicacion;
use App\Models\Sitio;
use App\Models\VersionContenido;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

/**
 * Resuelve, para la petición actual, el valor de cada campo editable: primero
 * busca un override guardado en la base (tabla contenidos_sitio) para la versión
 * aplicable; si no lo hay, devuelve el valor por defecto que el propio blade
 * declara, y en su defecto el del manifiesto.
 *
 * Se registra como singleton y lo activa el middleware ResolveActiveMicrosite.
 * Si nunca se activa —o si el sitio todavía no tiene fila en `sitios`—, sigue
 * devolviendo los valores por defecto, de modo que EL CMS NUNCA PUEDE TUMBAR EL
 * FRONT: la página se pinta igual, con el contenido escrito en el blade.
 *
 * Diferencias con el de disfrutacms, del que viene (§2.2 del reporte):
 *   - Un solo idioma. La columna `locale` se conserva con valor fijo 'es' para
 *     no pagar una migración dolorosa el día que haya inglés, pero aquí no hay
 *     traductor ni archivos de idioma: los valores por defecto viven en el blade.
 *   - Sin noticias centrales ni galerías.
 */
class MicrositeContentResolver
{
    /** Único idioma del proyecto. Ver la nota de arriba sobre la columna. */
    public const LOCALE = 'es';

    /**
     * "Idioma" neutro bajo el que se guardan los MEDIOS y los ENLACES. No es un
     * idioma real; se conserva del proyecto de referencia porque el editor y las
     * consultas ya distinguen por él, y porque marca en la propia fila qué
     * valores no se traducirían nunca.
     */
    public const MEDIA_LOCALE = '_';

    private ?string $claveSitio = null;

    private ?Sitio $sitio = null;

    /** ¿Resolver en modo vista previa (lee el borrador en vez de lo publicado)? */
    private bool $vistaPrevia = false;

    /** Id de la versión a leer en esta petición; false = aún sin resolver. */
    private int|false|null $versionId = false;

    /** @var array<string, array<string, mixed>> Campos del manifiesto indexados por 'key'. */
    private array $camposPorClave = [];

    /** @var array<string, array<string, array{value: ?string, media_path: ?string}>> Overrides por idioma (memo por petición). */
    private array $overridesPorIdioma = [];

    /** @var array<int, string>|null Slug de cada publicación publicada (memo por petición). */
    private ?array $slugsPublicados = null;

    public function __construct(private MicrositeRegistry $registry) {}

    /**
     * Activa el resolutor para esta petición.
     *
     * @param  bool  $vistaPrevia  true lee el BORRADOR (vista previa del panel);
     *                             false, la versión PUBLICADA (sitio público).
     */
    public function activate(string $claveSitio, ?Sitio $sitio, bool $vistaPrevia = false): void
    {
        $this->claveSitio = $claveSitio;
        $this->sitio = $sitio;
        $this->vistaPrevia = $vistaPrevia;
        $this->versionId = false;
        $this->camposPorClave = $this->registry->fieldsByKey($claveSitio);
        $this->overridesPorIdioma = [];
        $this->slugsPublicados = null;
    }

    public function estaActivo(): bool
    {
        return $this->claveSitio !== null;
    }

    /** Clave del sitio activo en esta petición (o null si ninguno). */
    public function claveActiva(): ?string
    {
        return $this->claveSitio;
    }

    /** ¿Se está pintando la vista previa del borrador? */
    public function esVistaPrevia(): bool
    {
        return $this->vistaPrevia;
    }

    /** Fila del sitio activo, o null mientras nadie lo haya creado. */
    public function sitioActivo(): ?Sitio
    {
        return $this->sitio;
    }

    /**
     * Valor textual de un campo por su clave.
     *
     * Precedencia: override del panel → valor por defecto en línea (el que pasa
     * la directiva, fuente de verdad del blade) → valor por defecto del
     * manifiesto. El default en línea hace que el render no dependa del
     * manifiesto: aunque la caché esté fría, el blade muestra su propio texto.
     */
    public function field(string $key, ?string $inlineDefault = null): string
    {
        $override = $this->overridesDe(self::LOCALE)[$key] ?? null;

        if ($override && ($override['value'] ?? null) !== null && $override['value'] !== '') {
            return (string) $override['value'];
        }

        if ($inlineDefault !== null) {
            return $inlineDefault;
        }

        return $this->porDefecto($key);
    }

    /**
     * URL de un campo multimedia por su clave.
     *
     * SE COMPRUEBA QUE EL ARCHIVO ESTÉ, y no solo que la fila lo nombre: la fila
     * vive en la base y el archivo en public/media (el disco público). Aunque
     * esa carpeta viaja en el repositorio, cuando una base se llena con un
     * volcado de otra máquina pueden quedar filas apuntando a archivos que no
     * existen. Con la comprobación, una
     * referencia perdida hace lo mismo que si nunca se hubiera subido nada: la
     * página cae a la imagen de fábrica, que SÍ está en el repositorio. Es la
     * diferencia entre un hueco roto y la fotografía original.
     */
    public function media(string $key, ?string $inlineDefault = null): string
    {
        $override = $this->overridesDe(self::MEDIA_LOCALE)[$key] ?? null;

        if ($override && ! empty($override['media_path'])) {
            $ruta = (string) $override['media_path'];

            if (Storage::disk('public')->exists($ruta)) {
                return Storage::disk('public')->url($ruta);
            }
        }

        if ($inlineDefault !== null && $inlineDefault !== '') {
            return $inlineDefault;
        }

        $campo = $this->camposPorClave[$key] ?? null;

        if ($campo && ! empty($campo['default_asset'])) {
            return (string) $campo['default_asset'];
        }

        if ($campo && ! empty($campo['default'])) {
            return (string) $campo['default'];
        }

        return '';
    }

    /**
     * URL de un ENLACE EXTERNO editable. Como los medios, es neutro al idioma.
     */
    public function link(string $key, ?string $inlineDefault = null): string
    {
        $override = $this->overridesDe(self::MEDIA_LOCALE)[$key] ?? null;

        if ($override && ($override['value'] ?? null) !== null && $override['value'] !== '') {
            return (string) $override['value'];
        }

        if ($inlineDefault !== null) {
            return $inlineDefault;
        }

        return $this->porDefecto($key);
    }

    /**
     * URL de la PUBLICACIÓN elegida en el panel para un punto de enlace.
     *
     * Lo que se guarda es el ID, no la dirección: si alguien cambia el slug el
     * enlace sigue apuntando a donde debe, y si borra la publicación el enlace
     * desaparece en vez de quedar roto.
     */
    public function publicacionUrl(string $key): string
    {
        $override = $this->overridesDe(self::MEDIA_LOCALE)[$key] ?? null;
        $id = (int) ($override['value'] ?? 0);

        if ($id <= 0) {
            return '';
        }

        /*
         * En la vista previa del panel no se enlaza. Dos motivos: el enlace se
         * pinta como una capa por encima de la tarjeta y taparía los textos
         * justo cuando hay que poder clicarlos para elegirlos, y además navegar
         * fuera de la vista previa saca al editor de su propia pantalla.
         */
        if ($this->vistaPrevia) {
            return '';
        }

        $slug = $this->slugsPublicados()[$id] ?? null;

        if ($slug === null) {
            return '';
        }

        return Route::has('noticias.show')
            ? route('noticias.show', ['slug' => $slug])
            : '';
    }

    /**
     * Slugs de las publicaciones publicadas, por id. Una sola consulta por
     * petición aunque la página tenga muchos enlaces.
     *
     * No se cachea a propósito: al publicar o retirar una publicación el enlace
     * tiene que aparecer o desaparecer en el acto.
     *
     * @return array<int, string>
     */
    private function slugsPublicados(): array
    {
        if ($this->slugsPublicados !== null) {
            return $this->slugsPublicados;
        }

        return $this->slugsPublicados = Publicacion::query()
            ->publicadas()
            ->pluck('slug', 'id')
            ->all();
    }

    /**
     * LAS ALINEACIONES ELEGIDAS EN EL PANEL (2026-10-30): clave del texto =>
     * left|center|right|justify.
     *
     * Cada texto del panel tiene su campo hermano `<clave>.alinear` (ver
     * ContentSchema::conAlineacion). Aquí solo salen los que alguien cambió:
     * sin fila, el texto se alinea como lo diseñó la hoja de estilos. Lo pinta
     * microsite_alineaciones_css() en el <head>.
     *
     * @return array<string, string>
     */
    public function alineaciones(): array
    {
        $valores = [
            'izquierda' => 'left',
            'centro' => 'center',
            'derecha' => 'right',
            'justificado' => 'justify',
        ];

        $alineaciones = [];

        foreach ($this->overridesDe(self::MEDIA_LOCALE) as $clave => $fila) {
            if (! str_ends_with((string) $clave, '.alinear')) {
                continue;
            }

            $valor = $valores[(string) ($fila['value'] ?? '')] ?? null;

            if ($valor !== null) {
                $alineaciones[substr((string) $clave, 0, -strlen('.alinear'))] = $valor;
            }
        }

        return $alineaciones;
    }

    /**
     * Overrides del sitio activo para un idioma, indexados por clave.
     *
     * En el sitio público el resultado se sirve desde la caché y se reconstruye
     * SOLO al publicar (ver limpiarCache): así el visitante común no consulta la
     * base. En vista previa siempre se lee en vivo, para que quien edita vea sus
     * cambios al instante. Por eso, cuando algo "no se ve", la primera pregunta
     * no es "¿hay un error?" sino "¿está publicado, o solo guardado?".
     *
     * @return array<string, array{value: ?string, media_path: ?string}>
     */
    private function overridesDe(string $locale): array
    {
        if (isset($this->overridesPorIdioma[$locale])) {
            return $this->overridesPorIdioma[$locale];
        }

        if (! $this->sitio) {
            return $this->overridesPorIdioma[$locale] = [];
        }

        if ($this->vistaPrevia) {
            return $this->overridesPorIdioma[$locale] = $this->cargarOverrides($locale);
        }

        return $this->overridesPorIdioma[$locale] = Cache::rememberForever(
            self::claveDeCache($this->sitio->getKey(), $locale),
            fn (): array => $this->cargarOverrides($locale),
        );
    }

    /**
     * Lee de la base los overrides de la versión aplicable como arrays planos
     * (sin hidratar modelos, para que la caché sea ligera).
     *
     * @return array<string, array{value: ?string, media_path: ?string}>
     */
    private function cargarOverrides(string $locale): array
    {
        $versionId = $this->versionId();

        if ($versionId === null) {
            return [];
        }

        return ContenidoSitio::query()
            ->where('version_id', $versionId)
            ->where('locale', $locale)
            ->get(['clave', 'valor', 'ruta_medio'])
            ->mapWithKeys(fn (ContenidoSitio $fila): array => [
                $fila->clave => ['value' => $fila->valor, 'media_path' => $fila->ruta_medio],
            ])
            ->all();
    }

    /**
     * Invalida la caché del contenido publicado. La llama el editor al publicar,
     * único punto donde cambia lo que ve el público.
     */
    public static function limpiarCache(int $sitioId): void
    {
        foreach ([self::LOCALE, self::MEDIA_LOCALE] as $locale) {
            Cache::forget(self::claveDeCache($sitioId, $locale));
        }
    }

    private static function claveDeCache(int $sitioId, string $locale): string
    {
        return "sitio:contenido:{$sitioId}:{$locale}";
    }

    /**
     * Id de la versión a leer en esta petición. En vista previa, el borrador (con
     * respaldo a la publicada); en el sitio público, la publicada. null cuando no
     * hay ninguna, que equivale a "usa los valores de fábrica del blade".
     */
    private function versionId(): ?int
    {
        if ($this->versionId !== false) {
            return $this->versionId;
        }

        if (! $this->sitio) {
            return $this->versionId = null;
        }

        $publicada = VersionContenido::publicadaDe($this->sitio);

        if ($this->vistaPrevia) {
            $borrador = VersionContenido::query()
                ->where('sitio_id', $this->sitio->getKey())
                ->where('estado', VersionContenido::ESTADO_BORRADOR)
                ->first();

            return $this->versionId = ($borrador ?? $publicada)?->getKey();
        }

        return $this->versionId = $publicada?->getKey();
    }

    /** Valor por defecto de un campo textual, según el manifiesto. */
    private function porDefecto(string $key): string
    {
        $campo = $this->camposPorClave[$key] ?? null;

        if (! $campo) {
            return '';
        }

        if (array_key_exists('default', $campo) && $campo['default'] !== null) {
            return (string) $campo['default'];
        }

        return '';
    }
}
