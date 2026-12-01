<?php

namespace CasaDelPueblo\Sitio\Cms;

use App\Microsites\BladeSchema;
use CasaDelPueblo\Sitio\Data\Catalogo;

/**
 * Manifiesto de campos editables del sitio.
 *
 * Dos fuentes, como en el otro sitio de este servidor:
 *
 *   1. LO QUE DESCUBRE EL ESCÁNER en los blades (BladeSchema): cada @msText,
 *      @msHtml, @msPlain, @msMedia, @msLink… con clave LITERAL. Es casi todo:
 *      cualquier texto que se ve en la página. Lo edita el SUPERADMIN en
 *      panel → Contenido del sitio, con su alineación.
 *   2. LO DECLARADO AQUÍ A MANO: lo que el blade no puede declarar (una lista,
 *      un valor que se lee en una variable antes de pintarse) y, sobre todo,
 *      LOS DATOS DE LA CASA.
 *
 * ─────────────────────────────────────────────────────────────────────────
 * LOS DATOS DE LA CASA: todo lo que empieza por «datos.»
 * ─────────────────────────────────────────────────────────────────────────
 * Localidades, dirección, horarios, WhatsApp, Facebook, correo y responsable.
 * Son la información útil que sustituye a la de muestra, y los llena el ADMIN
 * en panel → Datos de la Casa (App\Filament\Pages\DatosDeLaCasa), que solo
 * enseña y solo publica estas claves. El superadmin los ve también en
 * «Contenido del sitio», pestaña «Datos de la Casa».
 *
 * EL LÍMITE DEL ESCÁNER: solo lee CADENAS LITERALES. Una clave armada con una
 * variable se pinta bien pero NO sale en el panel: se declara aquí.
 */
class ContentSchema
{
    /** El prefijo de las claves que edita el admin. */
    public const PREFIJO_DE_DATOS = 'datos.';

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function fields(): array
    {
        $aMano = array_merge(
            self::camposDeLaPortada(),
            self::camposDeDatos(),
            self::camposGenerales(),
        );

        return self::conAlineacion(array_merge(
            $aMano,
            BladeSchema::fromViews(__DIR__.'/../../resources/views'),
        ));
    }

    /** ¿Este campo es de los que edita el admin? */
    public static function esDato(array $campo): bool
    {
        return str_starts_with((string) ($campo['key'] ?? ''), self::PREFIJO_DE_DATOS);
    }

    /**
     * Dos textos de la portada que la plantilla PARTE antes de pintarlos, así
     * que el escáner no los ve (inicio.blade.php los lee con microsite_plain):
     *
     *   · el titular grande: su última palabra lleva el subrayado dorado;
     *   · las palabras clave: cada una, separada por «·», es una pieza.
     *
     * Van primero para que el titular encabece la pestaña «Portada».
     *
     * @return array<int, array<string, mixed>>
     */
    private static function camposDeLaPortada(): array
    {
        $grupo = 'Portada · Inicio';

        return [
            self::texto('inicio.hero.titulo', 'Aquí tu voz cuenta.', $grupo, 'Titular grande (la última palabra va subrayada en dorado)'),
            self::plano('inicio.hero.palabras', 'Escucha · Orientación · Comunidad · Gestión', $grupo, 'Palabras clave debajo de la portada (sepáralas con «·»)'),
        ];
    }

    /**
     * LOS DATOS DE LA CASA (los edita el admin).
     *
     * Vacíos de fábrica a propósito: la página escribe «Por confirmar» en su
     * lugar, nunca un corchete. Las localidades sí traen la lista del boceto.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function camposDeDatos(): array
    {
        $contacto = 'Datos de la Casa · Contacto («Estamos cerca de ti»)';

        return [
            self::lista('datos.localidades', Catalogo::localidadesDeFabrica(), 'Datos de la Casa · Localidades', 'Localidades y comunidades'),

            self::plano('datos.contacto.direccion', '', $contacto, 'Dirección (calle, número, colonia)'),
            self::plano('datos.contacto.horarios', '', $contacto, 'Días y horarios de atención'),
            self::plano('datos.contacto.whatsapp_numero', '', $contacto, 'WhatsApp · número con lada (p. ej. 279 123 4567)'),
            self::plano('datos.contacto.whatsapp_mensaje', 'Hola, quiero información de La Casa del Pueblo.', $contacto, 'WhatsApp · mensaje con el que se abre la conversación'),
            self::enlace('datos.contacto.facebook', '', $contacto, 'Facebook · dirección completa de la página (https://…)'),
            self::plano('datos.contacto.correo', '', $contacto, 'Correo electrónico'),
            self::plano('datos.contacto.responsable', '', $contacto, 'Responsable (nombre y cargo)'),
        ];
    }

    /**
     * Lo general que no sale de un blade con clave literal: Google y la imagen
     * para compartir el enlace en redes. Los edita el superadmin.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function camposGenerales(): array
    {
        $grupo = 'General · Google y redes';

        return [
            // Search Console: «Etiqueta HTML» (el código de content="…", o la
            // etiqueta entera: se limpia sola) o «Archivo HTML» (solo el nombre,
            // google1234abcd.html: lo sirve VerificacionGoogleController).
            self::plano('general.seo.google_verificacion', '', $grupo, 'Search Console · código de verificación (etiqueta HTML)'),
            self::plano('general.seo.google_archivo', '', $grupo, 'Search Console · nombre del archivo HTML (google….html)'),
            self::medio('general.seo.imagen', $grupo, 'Imagen al compartir el enlace en WhatsApp o Facebook (1200 × 630)'),
            // Vacío = «© » y el año en curso, que se actualiza solo.
            self::plano('general.pie.copyright', '', 'General · Pie de página', 'Aviso de derechos — vacío = «© » y el año, solo'),
        ];
    }

    /**
     * Detrás de cada titular y cada párrafo va un campo hermano
     * `<clave>.alinear`: cinco botones en el panel (izquierda, centro,
     * derecha, justificado, como el diseño). Lo pinta
     * microsite_alineaciones_css() con el data-ms-field de cada texto.
     *
     * Los `plain` no lo llevan: son atributos, rótulos y datos.
     *
     * @param  array<int, array<string, mixed>>  $campos
     * @return array<int, array<string, mixed>>
     */
    private static function conAlineacion(array $campos): array
    {
        $deTexto = ['text', 'textarea', 'richtext'];

        // El tipo que manda es el último (como MicrositeRegistry::dedupe()).
        $final = array_column($campos, null, 'key');
        $hecho = [];
        $resultado = [];

        foreach ($campos as $campo) {
            $resultado[] = $campo;
            $clave = (string) ($campo['key'] ?? '');

            if (isset($hecho[$clave])
                || ! in_array($campo['type'] ?? '', $deTexto, true)
                || ! in_array($final[$clave]['type'] ?? '', $deTexto, true)) {
                continue;
            }

            $hecho[$clave] = true;

            $resultado[] = [
                'key' => $clave.'.alinear',
                'page' => $final[$clave]['page'],
                'group' => $final[$clave]['group'],
                'label' => $final[$clave]['label'].' · alineación',
                'type' => 'alinear',
                'neutral' => true,
                'default' => '',
            ];
        }

        return $resultado;
    }

    /**
     * Una lista de longitud libre: un repetidor con «Añadir», papelera y
     * arrastrar. Se guarda en UNA fila, un elemento por renglón; la lee
     * microsite_lista(). Vacía = la lista de fábrica.
     *
     * @param  array<int, string>  $defecto
     * @return array<string, mixed>
     */
    private static function lista(string $clave, array $defecto, string $grupo, string $etiqueta): array
    {
        return [
            'key' => $clave,
            'page' => explode('.', $clave)[0],
            'group' => $grupo,
            'label' => $etiqueta,
            'type' => 'lista',
            'default' => implode("\n", $defecto),
        ];
    }

    /**
     * Texto de una línea, como un @msText del blade (lleva su alineación).
     *
     * @return array<string, mixed>
     */
    private static function texto(string $clave, string $defecto, string $grupo, string $etiqueta): array
    {
        return [
            'key' => $clave,
            'page' => explode('.', $clave)[0],
            'group' => $grupo,
            'label' => $etiqueta,
            'type' => 'text',
            'default' => $defecto,
        ];
    }

    /**
     * Texto PLANO, sin barra de formato: rótulos, datos y lo que vive dentro
     * de un atributo.
     *
     * @return array<string, mixed>
     */
    private static function plano(string $clave, string $defecto, string $grupo, string $etiqueta): array
    {
        return [
            'key' => $clave,
            'page' => explode('.', $clave)[0],
            'group' => $grupo,
            'label' => $etiqueta,
            'type' => 'plain',
            'default' => $defecto,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function medio(string $clave, string $grupo, string $etiqueta): array
    {
        return [
            'key' => $clave,
            'page' => explode('.', $clave)[0],
            'group' => $grupo,
            'label' => $etiqueta,
            'type' => 'image',
            'default_asset' => '',
        ];
    }

    /**
     * Enlace EXTERNO (https://…). Neutro al idioma: lo lee microsite_url().
     *
     * @return array<string, mixed>
     */
    private static function enlace(string $clave, string $defecto, string $grupo, string $etiqueta): array
    {
        return [
            'key' => $clave,
            'page' => explode('.', $clave)[0],
            'group' => $grupo,
            'label' => $etiqueta,
            'type' => 'url',
            'neutral' => true,
            'default' => $defecto,
        ];
    }
}
