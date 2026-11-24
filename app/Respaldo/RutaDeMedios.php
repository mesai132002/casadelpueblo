<?php

namespace App\Respaldo;

use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\PathGenerator\DefaultPathGenerator;

/**
 * Dónde guarda medialibrary cada archivo subido: igual que siempre
 * (`{id}/archivo.jpg`), salvo lo subido EN EL SERVIDOR, que va a
 * `servidor/{id}/archivo.jpg` (octubre de 2026).
 *
 * POR QUÉ SE SEPARA. public/media viaja en git: lo subido en la máquina de
 * desarrollo llega al servidor con el `git pull`. Pero lo subido en el panel del
 * servidor NO está en git, y si viviera en la misma carpeta, el día que esos
 * archivos se trajeran a desarrollo y se subieran, el `git pull` del servidor se
 * negaría a pisarlos («untracked working tree files would be overwritten»).
 *
 * Con su propia carpeta, y esa carpeta en el .gitignore (public/media/servidor/),
 * git no la mira en ninguna de las dos máquinas: allá los archivos se quedan
 * donde se subieron, y aquí llegan con «Descargar datos» + `sitio:traer-servidor`
 * solo para verlos en local.
 *
 * QUIÉN DECIDE LA CARPETA: la propiedad `origen` de la fila de `media`, que se
 * pone al crearla en producción (AppServiceProvider::subidasDelServidor()). Así
 * la ruta de un archivo no depende de en qué máquina se pinte: una portada
 * subida en el servidor se busca en servidor/ también en desarrollo. Las filas
 * de antes no la tienen, y se quedan exactamente donde estaban.
 */
class RutaDeMedios extends DefaultPathGenerator
{
    public const CARPETA_DEL_SERVIDOR = 'servidor';

    public const ORIGEN_SERVIDOR = 'servidor';

    protected function getBasePath(Media $media): string
    {
        $base = (string) parent::getBasePath($media);

        return $media->getCustomProperty('origen') === self::ORIGEN_SERVIDOR
            ? self::CARPETA_DEL_SERVIDOR.'/'.$base
            : $base;
    }
}
