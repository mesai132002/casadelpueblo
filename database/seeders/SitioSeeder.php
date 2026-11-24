<?php

namespace Database\Seeders;

use App\Models\Sitio;
use App\Models\User;
use App\Models\VersionContenido;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * La fila del sitio, su borrador y DOS CUENTAS DE ARRANQUE (solo en la laptop):
 *
 *   superadmin@casadelpueblo.test   superadmin  (todo el sitio)
 *   admin@casadelpueblo.test        admin       (noticias, carrusel, datos, solicitudes)
 *
 * La contraseña de las dos es ADMIN_PASSWORD del .env («password» si está
 * vacía, y lo avisa). Se cambian en el panel → Cuentas: el nombre, el correo
 * de verdad y una contraseña propia. Al servidor llegan con
 * `sitio:servidor --usuarios`, por un canal privado, nunca por git.
 *
 * Se puede correr dos veces: no duplica ni cambia contraseñas ya puestas.
 */
class SitioSeeder extends Seeder
{
    public function run(): void
    {
        $sitio = Sitio::updateOrCreate(
            ['clave' => Sitio::CLAVE],
            [
                'nombre' => 'La Casa del Pueblo',
                'slug' => 'casadelpueblo',
                'activo' => true,
            ],
        );

        Sitio::olvidar();
        VersionContenido::borradorDe($sitio);

        $contrasena = (string) config('sitio.admin_password');

        foreach ([
            ['superadmin@casadelpueblo.test', 'Superadmin', User::ROL_SUPERADMIN],
            ['admin@casadelpueblo.test', 'Admin', User::ROL_ADMIN],
        ] as [$correo, $nombre, $rol]) {
            $usuario = User::firstOrNew(['email' => $correo]);

            if (! $usuario->exists) {
                $usuario->name = $nombre;
                $usuario->password = Hash::make($contrasena);
                $usuario->rol = $rol;
                $usuario->save();
            }
        }

        $this->command?->info('Sitio y cuentas listos: superadmin@casadelpueblo.test y admin@casadelpueblo.test');

        if ($contrasena === 'password') {
            $this->command?->warn(
                'La contraseña es "password" porque ADMIN_PASSWORD está vacía en el .env. '.
                'Cámbiala en el panel → Cuentas antes de mandar las cuentas al servidor.'
            );
        }
    }
}
