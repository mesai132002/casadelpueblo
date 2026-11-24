<?php

namespace App\Filament\AvatarProviders;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentColor;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * Avatar con las iniciales del usuario, dibujado en este mismo servidor.
 *
 * Sustituye al proveedor de Filament, que los pide a ui-avatars.com pasando el
 * NOMBRE del usuario en la dirección. Eso manda a un tercero, en cada carga de
 * cada pantalla del panel, quién está trabajando y desde qué IP; y deja el panel
 * dependiendo de que ese servicio siga existiendo. Además, la política de
 * seguridad de este proyecto (config/csp.php) bloquea las imágenes de fuera, así
 * que sin esto el avatar sale roto.
 *
 * El resultado es un SVG en un data: URI, así que no hay ninguna petición extra:
 * el avatar viaja dentro del propio HTML.
 */
class AvatarDeIniciales implements AvatarProvider
{
    public function get(Model|Authenticatable $record): string
    {
        $iniciales = $this->iniciales(Filament::getNameForDefaultAvatar($record));
        $fondo = Color::convertToHex(FilamentColor::getColor('gray')[950] ?? Color::Gray[950]);

        $svg = <<<SVG
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" width="100" height="100">
                <rect width="100" height="100" fill="{$fondo}"/>
                <text x="50" y="50" fill="#FFFFFF" font-family="sans-serif" font-size="40" font-weight="500"
                      text-anchor="middle" dominant-baseline="central">{$iniciales}</text>
            </svg>
            SVG;

        // base64 en vez de SVG en crudo: evita tener que escapar comillas y
        // almohadillas de los colores dentro del atributo src.
        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    /**
     * Hasta dos iniciales del nombre. Se escapan porque acaban dentro de un SVG
     * (un apellido con "&" rompería el documento).
     */
    private function iniciales(string $nombre): string
    {
        $iniciales = str($nombre)
            ->trim()
            ->explode(' ')
            ->filter(fn (string $parte): bool => filled($parte))
            ->take(2)
            ->map(fn (string $parte): string => mb_strtoupper(mb_substr($parte, 0, 1)))
            ->join('');

        return htmlspecialchars($iniciales, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}
