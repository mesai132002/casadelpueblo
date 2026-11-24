<?php

namespace App\Filament\Pages;

use App\Models\User;
use CasaDelPueblo\Sitio\Cms\ContentSchema;

/**
 * «Datos de la Casa» — la pantalla del ADMIN para llenar el sitio con datos
 * útiles en lugar de los de muestra:
 *
 *   · las LOCALIDADES de «Gestión comunitaria»;
 *   · las filas de CONTACTO de «Estamos cerca de ti» (dirección, horarios,
 *     WhatsApp, Facebook, correo, responsable). El WhatsApp es también el del
 *     botón dorado de la portada y el que se abre al enviar el formulario.
 *
 * Es el MISMO editor que «Contenido del sitio» (vista previa al lado,
 * «Guardar borrador» y «Publicar»), filtrado a las claves `datos.*`: solo
 * enseña, guarda y publica esos campos. Los textos del diseño no se tocan
 * desde aquí. Las noticias, el carrusel y las solicitudes tienen su propia
 * pantalla.
 */
class DatosDeLaCasa extends EditarContenido
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-map-pin';

    protected static ?string $navigationLabel = 'Datos de la Casa';

    protected static ?string $title = 'Datos de la Casa';

    protected static ?string $slug = 'datos';

    protected static ?int $navigationSort = 5;

    protected static string|\UnitEnum|null $navigationGroup = null;

    public string $pagina = 'datos';

    /** Los dos roles llenan los datos. */
    public static function canAccess(): bool
    {
        $usuario = auth()->user();

        return $usuario instanceof User && $usuario->puedeEditarDatos();
    }

    /**
     * @param  array<string, mixed>  $campo
     */
    protected function incluye(array $campo): bool
    {
        return ContentSchema::esDato($campo);
    }
}
