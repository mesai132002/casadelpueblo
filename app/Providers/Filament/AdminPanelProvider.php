<?php

namespace App\Providers\Filament;

use App\Filament\AvatarProviders\AvatarDeIniciales;
use App\Filament\Pages\DatosDeLaCasa;
use App\Filament\Pages\EditarContenido;
use App\Models\User;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * El panel /admin. Un solo panel, sin multi-tenancy: hay un solo sitio.
 *
 * EL MENÚ, SEGÚN EL ROL (App\Models\User):
 *
 *   los dos        Solicitudes · Datos de la Casa · Carrusel ·
 *                  Noticias y actividades (y sus Tipos)
 *   superadmin     además: Contenido del sitio (todos los textos), Cuentas y
 *                  Descargar datos (grupo «Superadmin»)
 *
 *   los dos        además, al final: «Laboratorio de diseño» (abre
 *                  /experimentar-diseno en otra pestaña)
 *
 * Cada pantalla decide en su canAccess() quién la ve; aquí solo se ordena.
 *
 * LA PANTALLA DE INICIO no es el tablero de Filament: el superadmin entra al
 * editor de contenido y el admin a «Datos de la Casa».
 */
class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName('La Casa del Pueblo')
            ->favicon(url('/module-assets/casadelpueblo/imagenes/favicon.svg'))
            // Los avatares se dibujan aquí, con las iniciales: Filament se los
            // pediría a un servicio de fuera mandándole el nombre del usuario.
            ->defaultAvatarProvider(AvatarDeIniciales::class)
            // Los colores del sitio, también dentro del panel.
            ->colors([
                'primary' => Color::hex('#A71930'),
                'warning' => Color::hex('#D8B56D'),
                'danger' => Color::hex('#C4442F'),
            ])
            ->homeUrl(function (): string {
                $usuario = auth()->user();

                return $usuario instanceof User && $usuario->esSuperadmin()
                    ? EditarContenido::getUrl()
                    : DatosDeLaCasa::getUrl();
            })
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                DatosDeLaCasa::class,
                EditarContenido::class,
            ])
            ->navigationGroups([
                'Noticias y actividades',
                'Superadmin',
            ])
            /*
             * EL LABORATORIO DE DISEÑO: la portada con otro diseño, para elegir
             * sección por sección antes de cambiar la de verdad. Es una página
             * del sitio con su propia hoja (no una pantalla del panel), así que
             * se abre en OTRA PESTAÑA: volver de ella con «atrás» dejaría el
             * panel a medio cargar. La puerta la cierra el controlador (solo
             * con sesión del panel). Ver modules/casadelpueblo/routes/web.php.
             */
            ->navigationItems([
                NavigationItem::make('Laboratorio de diseño')
                    ->icon('heroicon-o-beaker')
                    ->sort(90)
                    ->openUrlInNewTab()
                    ->url(fn (): string => route('sitio.laboratorio')),
                // La portada con lo elegido en el laboratorio, a todo el ancho.
                NavigationItem::make('Muestra del nuevo diseño')
                    ->icon('heroicon-o-sparkles')
                    ->sort(91)
                    ->openUrlInNewTab()
                    ->url(fn (): string => route('sitio.laboratorio.muestra')),
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
