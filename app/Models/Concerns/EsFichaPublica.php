<?php

namespace App\Models\Concerns;

use App\Contenido\CuerpoRico;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;

/**
 * LO QUE COMPARTEN LAS FICHAS PÚBLICAS DEL SITIO (hoy, las noticias y
 * actividades). Una clase de ficha nueva lo recibe con solo usar el trait.
 *
 *   ENLACE CORTO      <dominio>/<atajo> → la ficha (AtajoController).
 *                     Columna `atajo`, única entre todas las fichas.
 *   COMPARTIR         enlaceParaCompartir(): el corto si lo hay, si no el de
 *                     la ficha. Lo usan el botón flotante de la ficha y el
 *                     «Compartir» del panel.
 *   CUERPO RICO       cuerpoHtml(): imágenes, botones de contacto y vínculos
 *                     {{ whatsapp }}… resueltos y SANEADOS (CuerpoRico).
 *   DIRECCIONES VIEJAS  `slugs_anteriores`: cada vez que se cambia la
 *                     dirección (slug) de una ficha que ya existía, la vieja se
 *                     apunta aquí, y su ficha la redirige (301) a la nueva.
 *                     Corregir un título y su dirección ya no rompe los
 *                     enlaces repartidos.
 *
 * Quien use este trait declara dos cosas: el nombre de la ruta de su ficha y
 * qué es «visible al público» para él.
 */
trait EsFichaPublica
{
    /** El nombre de la ruta de la ficha: 'noticias.show'… */
    abstract public static function rutaDeFicha(): string;

    /**
     * Las que ve el público ahora mismo (publicadas, y en las publicaciones
     * además con su fecha cumplida).
     *
     * @return Builder<static>
     */
    abstract public static function visibles(): Builder;

    public function initializeEsFichaPublica(): void
    {
        $this->mergeFillable(['atajo']);
        $this->mergeCasts(['slugs_anteriores' => 'array']);
    }

    public static function bootEsFichaPublica(): void
    {
        /*
         * LA DIRECCIÓN VIEJA SE APUNTA AL GUARDAR, no en el formulario: así vale
         * se cambie desde donde se cambie. Una que se recupera deja de ser
         * «anterior» (si alguien vuelve a la dirección de antes, no puede
         * redirigirse a sí misma).
         */
        static::saving(static function (self $ficha): void {
            if (! $ficha->exists || ! $ficha->isDirty('slug')) {
                return;
            }

            $vieja = (string) $ficha->getOriginal('slug');
            $nueva = (string) $ficha->slug;
            $anteriores = array_values(array_filter(
                (array) ($ficha->slugs_anteriores ?? []),
                static fn (mixed $slug): bool => is_string($slug) && $slug !== '' && $slug !== $nueva,
            ));

            if ($vieja !== '' && $vieja !== $nueva && ! in_array($vieja, $anteriores, true)) {
                $anteriores[] = $vieja;
            }

            $ficha->slugs_anteriores = $anteriores === [] ? null : $anteriores;
        });
    }

    /** ¿La ve el público ahora mismo? Lo pregunta el «Compartir» del panel. */
    public function estaEnElSitio(): bool
    {
        return $this->exists && static::visibles()->whereKey($this->getKey())->exists();
    }

    /** La dirección completa de su ficha. */
    public function urlDeFicha(): string
    {
        return route(static::rutaDeFicha(), ['slug' => $this->slug]);
    }

    /**
     * EL ENLACE QUE SE REPARTE: el corto si tiene atajo (<dominio>/<atajo>)
     * y, si no, el de su ficha.
     */
    public function enlaceParaCompartir(): string
    {
        return filled($this->atajo)
            ? url('/'.$this->atajo)
            : $this->urlDeFicha();
    }

    /**
     * El cuerpo listo para pintar: con las imágenes colocadas, los botones de
     * contacto y los vínculos a redes resueltos, y saneado.
     */
    public function cuerpoHtml(): string
    {
        return CuerpoRico::html($this->cuerpo);
    }

    /**
     * ¿Hay una ficha VISIBLE que antes tenía esta dirección? Para la ficha que
     * no encuentra su slug: si lo tuvo otra, 301 a su dirección de ahora; si
     * no, el 404 de siempre.
     */
    public static function redirigeDireccionVieja(string $slug): RedirectResponse
    {
        abort_unless(preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) === 1, 404);

        // La lista se guarda como JSON (["vieja","otra"]): se busca la cadena
        // entre comillas. Un slug solo lleva minúsculas, números y guiones, así
        // que no hay comodines de LIKE que escapar. En PostgreSQL una columna
        // json no admite LIKE («operator does not exist: json ~~ unknown»):
        // se compara su texto.
        $ficha = static::visibles()
            ->whereRaw('CAST(slugs_anteriores AS TEXT) LIKE ?', ['%"'.$slug.'"%'])
            ->first();

        abort_if($ficha === null, 404);

        return redirect()->to($ficha->urlDeFicha(), 301);
    }
}
