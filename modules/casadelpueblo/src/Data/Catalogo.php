<?php

namespace CasaDelPueblo\Sitio\Data;

use App\Models\ContenidoSitio;
use App\Models\Sitio;
use App\Models\VersionContenido;
use Throwable;

/**
 * Lo que el sitio necesita saber y no es un texto suelto de una plantilla:
 * los nombres de las pestañas del panel, las vías de contacto y las listas de
 * fábrica.
 *
 * Los TEXTOS de fábrica viven en los blades (directivas @ms*); aquí solo lo
 * que leen a la vez varias piezas (el manifiesto, el editor, el cuerpo de las
 * noticias, la portada).
 */
class Catalogo
{
    /**
     * El nombre de cada pestaña del panel (primer tramo de la clave del campo).
     */
    public static function nombreDePagina(string $pagina): string
    {
        return [
            'general' => 'General',
            'inicio' => 'Portada',
            'datos' => 'Datos de la Casa',
            'noticias' => 'Noticias y actividades',
            'privacidad' => 'Aviso de privacidad',
            'obra' => 'Aviso de obra',
        ][$pagina] ?? ucfirst(str_replace(['_', '-'], ' ', $pagina));
    }

    /**
     * Las localidades de fábrica (las del boceto). La lista de verdad se edita
     * en panel → Datos de la Casa → Localidades (campo `datos.localidades`).
     *
     * @return array<int, string>
     */
    public static function localidadesDeFabrica(): array
    {
        return [
            'Paso de Ovejas (cabecera)',
            'Puente Jula',
            'Tolome',
            'El Hatito',
            'Mata Mateo',
            'Angostillo',
            'Patancán',
            'Las Trancas',
        ];
    }

    /**
     * Las localidades PUBLICADAS, leídas de la base. Las usa el panel (que no
     * enciende el resolutor de contenido de la página pública) para sugerir el
     * «Dónde» de una actividad. Sin nada publicado, las de fábrica.
     *
     * @return array<int, string>
     */
    public static function localidadesPublicadas(): array
    {
        try {
            $sitio = Sitio::actual();
            $version = $sitio ? VersionContenido::publicadaDe($sitio) : null;
            $valor = $version === null ? null : ContenidoSitio::query()
                ->where('version_id', $version->getKey())
                ->where('clave', 'datos.localidades')
                ->value('valor');
        } catch (Throwable) {
            $valor = null;
        }

        $filas = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $valor) ?: [])));

        return $filas !== [] ? $filas : self::localidadesDeFabrica();
    }

    /**
     * Las filas de «Estamos cerca de ti», en su orden: clave corta => rótulo.
     * Cada una es un campo de «Datos de la Casa» (`datos.contacto.<clave>`).
     * Una fila vacía sale como «Por confirmar» (nunca con corchetes).
     *
     * @return array<string, string>
     */
    public static function filasDeContacto(): array
    {
        return [
            'direccion' => 'Dirección',
            'horarios' => 'Horarios',
            'whatsapp' => 'WhatsApp',
            'facebook' => 'Facebook',
            'correo' => 'Correo',
            'responsable' => 'Responsable',
        ];
    }

    /**
     * Las vías que se pueden meter en el cuerpo de una noticia (el desplegable
     * «Vínculos» y el bloque «Botón de contacto» del editor). Se resuelven AL
     * PINTAR con lo que diga «Datos de la Casa»: cambiar el número lo cambia en
     * todas las noticias.
     *
     * @return array<string, array{rotulo: string, texto: string, tipo: string}>
     */
    public static function vinculosDeContacto(): array
    {
        return [
            'whatsapp' => ['rotulo' => 'WhatsApp (número)', 'texto' => '', 'tipo' => 'whatsapp'],
            'correo' => ['rotulo' => 'Correo', 'texto' => '', 'tipo' => 'correo'],
            'facebook' => ['rotulo' => 'Facebook', 'texto' => 'Facebook', 'tipo' => 'red'],
            'formulario' => ['rotulo' => 'Formulario «Queremos escucharte»', 'texto' => 'Comparte tu solicitud', 'tipo' => 'formulario'],
        ];
    }

    /**
     * Una vía resuelta: la dirección, el texto que se ve y si sale del sitio.
     * Una vía sin dato devuelve url '' y quien la pinta la deja como texto.
     *
     * @return array{url: string, texto: string, externo: bool}
     */
    public static function vinculo(string $clave): array
    {
        $vinculo = self::vinculosDeContacto()[$clave] ?? null;

        if ($vinculo === null) {
            return ['url' => '', 'texto' => '', 'externo' => false];
        }

        switch ($vinculo['tipo']) {
            case 'whatsapp':
                return ['url' => microsite_whatsapp(), 'texto' => self::whatsappLegible(), 'externo' => true];

            case 'correo':
                $correo = trim(microsite_plain('datos.contacto.correo', ''));

                return ['url' => $correo !== '' ? 'mailto:'.$correo : '', 'texto' => $correo, 'externo' => false];

            case 'formulario':
                return ['url' => url('/').'#escuchanos', 'texto' => $vinculo['texto'], 'externo' => false];
        }

        $url = self::facebook();

        return ['url' => $url, 'texto' => $vinculo['texto'], 'externo' => true];
    }

    /** El número de WhatsApp tal como se escribió en el panel, o ''. */
    public static function whatsappLegible(): string
    {
        return trim(microsite_plain('datos.contacto.whatsapp_numero', ''));
    }

    /** La página de Facebook (dirección completa), o '' si no hay. */
    public static function facebook(): string
    {
        $url = trim(microsite_url('datos.contacto.facebook', ''));

        return preg_match('#^https?://#i', $url) === 1 ? $url : '';
    }
}
