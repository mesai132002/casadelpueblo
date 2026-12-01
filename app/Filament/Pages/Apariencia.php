<?php

namespace App\Filament\Pages;

use App\Microsites\MicrositeContentResolver;
use App\Models\Sitio;
use App\Models\User;
use CasaDelPueblo\Sitio\Cms\Paleta;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * APARIENCIA (/admin/apariencia): los colores del sitio.
 *
 * Cuatro colores (CasaDelPueblo\Sitio\Cms\Paleta::COLORES) que pisan las
 * variables de casadelpueblo.css, así que uno elegido aquí cambia de golpe la
 * portada, los botones, las noticias y el pie.
 *
 * DEBAJO DEL FORMULARIO, UNA MUESTRA DEL SITIO (resources/views/filament/pages/
 * apariencia.blade.php) que se repinta MIENTRAS se eligen los colores, antes de
 * guardar, con el contraste de cada par que de verdad se pinta junto. Al
 * guardar, si algún par no llega a su mínimo, avisa (no lo impide).
 *
 * SOLO EL SUPERADMIN, como «Contenido del sitio»: los colores son la imagen de
 * la Casa. Se guarda en sitios.ajustes['paleta'] (sin borrador: se guarda y se
 * ve) y viaja al servidor con la tabla `sitios`.
 */
class Apariencia extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-swatch';

    protected static string|\UnitEnum|null $navigationGroup = 'Superadmin';

    protected static ?string $navigationLabel = 'Apariencia';

    protected static ?string $title = 'Colores del sitio';

    protected static ?string $slug = 'apariencia';

    protected static ?int $navigationSort = 15;

    protected string $view = 'filament.pages.apariencia';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $usuario = auth()->user();

        return $usuario instanceof User && $usuario->esSuperadmin();
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public function mount(): void
    {
        $this->form->fill(Paleta::deSitio(Sitio::actual()));
    }

    public function form(Schema $schema): Schema
    {
        $campos = [];

        foreach (Paleta::COLORES as $clave => [$defecto, $etiqueta, $ayuda]) {
            $campos[] = ColorPicker::make($clave)
                ->label($etiqueta)
                ->helperText($ayuda.' De fábrica: '.$defecto)
                ->required()
                // Solo hexadecimal: un rgb() o un nombre de color no se pueden
                // revisar ni mezclar.
                ->rules(['regex:/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/'])
                // Cada cambio repinta la muestra de abajo (sin guardar).
                ->live(debounce: 300);
        }

        return $schema
            ->components([
                Section::make('Paleta de La Casa del Pueblo')
                    ->description('Estos cuatro colores mandan sobre todo el sitio. Los tonos claros del texto sobre guinda y el guinda del tema oscuro se calculan solos a partir del guinda. La muestra de abajo cambia mientras eliges; el sitio, solo al guardar.')
                    ->columns(2)
                    ->schema($campos),
            ])
            ->statePath('data');
    }

    /**
     * La paleta que enseña la muestra: la del formulario (lo que se está
     * eligiendo), con lo que aún no es un color válido de fábrica.
     *
     * @return array<string, string>
     */
    public function paletaElegida(): array
    {
        return Paleta::completa(is_array($this->data) ? $this->data : []);
    }

    /** ¿Lo del formulario es distinto de lo guardado? */
    public function hayCambiosSinGuardar(): bool
    {
        return $this->paletaElegida() !== Paleta::deSitio(Sitio::actual());
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('guardar')
                ->label('Guardar colores')
                ->action('guardar'),

            Action::make('restaurar')
                ->label('Volver a los de fábrica')
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription('El sitio vuelve a los colores originales del diseño (guinda, guinda oscuro, dorado y el fondo claro de siempre).')
                ->visible(fn (): bool => Paleta::tieneCambios(Paleta::deSitio(Sitio::actual())))
                ->action('restaurar'),
        ];
    }

    public function guardar(): void
    {
        $colores = Paleta::completa($this->form->getState());
        $sitio = $this->sitio();

        $ajustes = $sitio->ajustes ?? [];
        $ajustes['paleta'] = $colores;
        $sitio->ajustes = $ajustes;
        $sitio->save();

        $this->olvida($sitio);
        $this->form->fill($colores);

        Notification::make()
            ->title('Colores guardados')
            ->body('El sitio ya se ve con la paleta nueva.')
            ->success()
            ->send();

        // Después de guardar y como aviso, no como bloqueo: se decide sabiendo.
        $avisos = Paleta::avisosDeContraste($colores);

        if ($avisos !== []) {
            Notification::make()
                ->title('Revisa el contraste')
                ->body(implode(' ', $avisos).' Con ese contraste, parte del texto es difícil de leer para muchas personas, sobre todo en el teléfono y al sol.')
                ->warning()
                ->persistent()
                ->send();
        }
    }

    public function restaurar(): void
    {
        $sitio = $this->sitio();

        $ajustes = $sitio->ajustes ?? [];
        unset($ajustes['paleta']);
        $sitio->ajustes = $ajustes;
        $sitio->save();

        $this->olvida($sitio);
        $this->form->fill(Paleta::deSitio($sitio));

        Notification::make()
            ->title('Colores restaurados')
            ->body('El sitio vuelve a los colores del diseño original.')
            ->success()
            ->send();
    }

    /** El resolutor guarda el sitio en caché: sin esto seguiría con los colores viejos. */
    private function olvida(Sitio $sitio): void
    {
        MicrositeContentResolver::limpiarCache($sitio->getKey());
        Sitio::olvidar();
    }

    private function sitio(): Sitio
    {
        $sitio = Sitio::actual();

        abort_unless($sitio instanceof Sitio, 404, 'Todavía no existe la fila del sitio (SitioSeeder).');

        return $sitio;
    }
}
