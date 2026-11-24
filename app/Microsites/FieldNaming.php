<?php

namespace App\Microsites;

/**
 * Reglas compartidas para derivar metadatos legibles de un campo editable a
 * partir de su "ruta" (la key partida por puntos), p. ej.
 * "carnaval.hero.inicio_label" => página "carnaval", grupo "Carnaval · Hero",
 * etiqueta "Inicio Label".
 *
 * Las usa BladeSchema (texto y medios marcados en el blade con @msText,
 *
 * @msMedia…) y también el manifiesto escrito a mano, de modo que un mismo campo
 * produce la misma página/grupo/etiqueta sin importar por qué vía se declaró.
 */
class FieldNaming
{
    /** "inicio_label" => "Inicio Label"; "san-juan-de-ulua" => "San Juan De Ulua" */
    public static function humanize(string $segment): string
    {
        return ucwords(str_replace(['_', '.', '-'], ' ', $segment));
    }

    /**
     * Grupo (sección del formulario) a partir de la ruta: "Página" o, si la ruta
     * tiene 3+ segmentos, "Página · Sección".
     *
     * @param  array<int, string>  $path
     */
    public static function group(array $path): string
    {
        $group = self::humanize($path[0] ?? '');

        if (count($path) >= 3) {
            $group .= ' · '.self::humanize($path[1]);
        }

        return $group;
    }

    /**
     * Etiqueta del campo a partir de la ruta.
     *
     * @param  array<int, string>  $path
     */
    public static function label(array $path): string
    {
        $count = count($path);

        if ($count <= 2) {
            return self::humanize($path[$count - 1] ?? '');
        }

        if ($count === 3) {
            return self::humanize($path[2]);
        }

        return self::humanize(implode(' ', array_slice($path, 2)));
    }

    /**
     * Tipo de campo de texto inferido del contenido: richtext si contiene HTML,
     * textarea si es largo, text en otro caso.
     */
    public static function textType(string $value): string
    {
        if (str_contains($value, '<')) {
            return 'richtext';
        }

        return mb_strlen($value) > 90 ? 'textarea' : 'text';
    }
}
