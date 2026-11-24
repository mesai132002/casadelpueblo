<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Quien entra al panel /admin. Dos tipos de cuenta, y nada más:
 *
 *   superadmin  TODO. Cualquier texto que se ve en el sitio (titulares,
 *               botones, avisos, con su alineación) en «Contenido del sitio»,
 *               las cuentas, «Descargar datos» y además todo lo de admin.
 *   admin       LOS DATOS: llena el sitio con información útil en lugar de la
 *               de muestra. Noticias y actividades, el carrusel, «Datos de la
 *               Casa» (localidades y contacto) y las solicitudes del
 *               formulario. No cambia la forma ni los textos del diseño.
 *
 * Sin paquetes de permisos: una columna `rol` basta para dos perfiles. Cada
 * pantalla del panel pregunta esSuperadmin() / puedeEditarDatos().
 */
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROL_SUPERADMIN = 'superadmin';

    public const ROL_ADMIN = 'admin';

    /** @var array<string, string> */
    public const ROLES = [
        self::ROL_SUPERADMIN => 'Superadmin · todo el sitio',
        self::ROL_ADMIN => 'Admin · noticias, carrusel, datos y solicitudes',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = ['name', 'email', 'password', 'rol'];

    /**
     * @var list<string>
     */
    protected $hidden = ['password', 'remember_token'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Entra al panel quien tenga uno de los dos roles. Una cuenta con un rol
     * desconocido (escrito a mano en la base) se queda fuera: es más seguro
     * que adivinar qué quiso decir.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return array_key_exists((string) $this->rol, self::ROLES);
    }

    public function esSuperadmin(): bool
    {
        return $this->rol === self::ROL_SUPERADMIN;
    }

    /** Noticias, carrusel, datos de la Casa y solicitudes: los dos roles. */
    public function puedeEditarDatos(): bool
    {
        return in_array($this->rol, [self::ROL_SUPERADMIN, self::ROL_ADMIN], true);
    }
}
