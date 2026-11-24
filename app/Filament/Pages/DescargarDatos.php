<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Respaldo\DescargaDelServidor;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\URL;
use Throwable;

/**
 * Superadmin → Descargar datos.
 *
 * Baja AL ORDENADOR DE QUIEN LO PIDE un .zip con lo que hay en la base de esta
 * instalación —el contenido, los archivos subidos aquí y, si se marca, los
 * Solicitudes— para cargarlo en la base local con `php artisan
 * sitio:traer-servidor`. El ciclo entero y el porqué están en
 * App\Respaldo\DescargaDelServidor.
 *
 * SOLO LA VE EL SUPERADMIN (rol `superadmin`): se
 * lleva el sitio entero y, con la casilla, datos personales de terceros.
 *
 * EL ARCHIVO NO SE QUEDA EN EL SERVIDOR. Se arma en storage/app/private/
 * descargas, se entrega por una dirección firmada que caduca a los diez
 * minutos (ruta `descargas.servidor`) y se borra en cuanto termina de bajar.
 */
class DescargarDatos extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-down-tray';

    protected static string|\UnitEnum|null $navigationGroup = 'Superadmin';

    protected static ?string $navigationLabel = 'Descargar datos';

    protected static ?string $title = 'Descargar los datos de este sitio';

    protected static ?string $slug = 'descargar-datos';

    protected static ?int $navigationSort = 30;

    protected string $view = 'filament.pages.descargar-datos';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $usuario = Filament::auth()->user();

        return $usuario instanceof User && $usuario->esSuperadmin();
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public function mount(): void
    {
        $this->form->fill(['con_solicitudes' => false]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Qué se descarga')
                    ->description('El contenido del sitio (textos, publicaciones, eventos, productos, casos, firmas y ajustes) y las imágenes que se subieron en este panel. Nunca las cuentas del panel ni sus contraseñas.')
                    ->schema([
                        Toggle::make('con_solicitudes')
                            ->label('Incluir los Solicitudes (datos personales)')
                            // En vivo: la tabla de abajo cuenta lo que se lleva.
                            ->live()
                            ->helperText('Las solicitudes del formulario: nombre, correo, teléfono. Si lo marcas, el archivo queda bajo tu responsabilidad: guárdalo en un equipo con contraseña, no lo compartas ni lo subas a git, y bórralo cuando ya no lo necesites (aviso de privacidad).'),
                    ]),
            ])
            ->statePath('data');
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('descargar')
                ->label('Descargar .zip (datos e imágenes)')
                ->icon('heroicon-o-arrow-down-tray')
                ->action('descargar'),

            // Solo los datos, en un .sql suelto (2026-10-26): no necesita la
            // extensión zip y es lo que se puede importar a mano en cualquier
            // MySQL. No lleva las imágenes subidas aquí.
            Action::make('soloDatos')
                ->label('Solo los datos (.sql)')
                ->icon('heroicon-o-circle-stack')
                ->color('gray')
                ->action('descargarSoloDatos'),
        ];
    }

    /**
     * Filas por tabla, para la vista: así quien descarga ve QUÉ se lleva.
     *
     * @return array<string, int>
     */
    public function tablas(): array
    {
        return DescargaDelServidor::tablas((bool) ($this->data['con_solicitudes'] ?? false));
    }

    public function descargarSoloDatos(): mixed
    {
        return $this->entrega(fn (bool $conSolicitudes): string => app(DescargaDelServidor::class)->generarSoloDatos($conSolicitudes));
    }

    public function descargar(): mixed
    {
        if (! DescargaDelServidor::disponible()) {
            Notification::make()
                ->title('Este servidor no puede armar archivos .zip')
                ->body('Usa «Solo los datos (.sql)»: lleva todo menos las imágenes subidas aquí. Para el .zip, quien administra el servidor puede activar «zip» en el PHP del dominio.')
                ->warning()
                ->send();

            return null;
        }

        return $this->entrega(fn (bool $conSolicitudes): string => app(DescargaDelServidor::class)->generar($conSolicitudes));
    }

    /**
     * Arma el archivo con `$arma` y redirige a su dirección firmada.
     *
     * @param  \Closure(bool): string  $arma
     */
    private function entrega(\Closure $arma): mixed
    {
        $conSolicitudes = (bool) ($this->form->getState()['con_solicitudes'] ?? false);

        try {
            $nombre = $arma($conSolicitudes);
        } catch (Throwable $error) {
            report($error);

            Notification::make()
                ->title('No se pudo armar la descarga')
                ->body($error->getMessage())
                ->danger()
                ->send();

            return null;
        }

        // Firma RELATIVA (absolute: false), a juego con `signed:relative` en la
        // ruta: no depende del esquema que vea PHP detrás de un proxy.
        return redirect()->to(URL::temporarySignedRoute(
            'descargas.servidor',
            now()->addMinutes(10),
            ['archivo' => $nombre],
            false,
        ));
    }
}
