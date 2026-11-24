<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Respaldo\DescargaDelServidor;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Entrega el .zip que arma Administración → Descargar datos, y lo borra.
 *
 * TRES CERROJOS, porque el archivo puede llevar datos personales:
 *   1. La dirección va FIRMADA y caduca a los diez minutos (middleware
 *      `signed`, ruta `descargas.servidor` en routes/web.php).
 *   2. Hace falta una sesión del panel con rol `superadmin`.
 *   3. El nombre tiene que tener la forma exacta que genera la descarga: nadie
 *      puede pedir por aquí otro archivo del disco.
 */
class DescargaController extends Controller
{
    public function servidor(Request $peticion, string $archivo): BinaryFileResponse
    {
        $usuario = $peticion->user();
        abort_unless($usuario instanceof User && $usuario->esSuperadmin(), 403);
        // El .zip de siempre o, desde el 2026-10-26, el .sql de «solo los datos».
        abort_unless(preg_match('/^casadelpueblo-servidor-\d{8}-\d{6}\.(zip|sql)$/', $archivo) === 1, 404);

        $ruta = DescargaDelServidor::carpetaTemporal().DIRECTORY_SEPARATOR.$archivo;
        abort_unless(is_file($ruta), 404);

        $tipo = str_ends_with($archivo, '.sql') ? 'application/sql' : 'application/zip';

        return response()->download($ruta, $archivo, ['Content-Type' => $tipo])->deleteFileAfterSend();
    }
}
