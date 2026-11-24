<?php

namespace App\Filament\Resources\Solicitudes;

use App\Filament\Resources\Solicitudes\Pages\ListSolicitudes;
use App\Models\Solicitud;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * SOLICITUDES — lo que llega por el formulario «Queremos escucharte».
 *
 * La ven y la atienden los dos roles. Nadie las crea ni las edita desde aquí
 * (son lo que escribió la persona): solo se LEEN, se marcan como ATENDIDAS
 * con una nota interna, se exportan y se BORRAN (cuando alguien pide que se
 * borren sus datos, o al pasar el plazo de conservación).
 *
 * DATOS PERSONALES DE TERCEROS: nunca viajan en git ni en el .sql del
 * servidor (ver App\Models\Solicitud).
 */
class SolicitudResource extends Resource
{
    protected static ?string $model = Solicitud::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInbox;

    protected static ?string $modelLabel = 'solicitud';

    protected static ?string $pluralModelLabel = 'solicitudes';

    protected static ?string $navigationLabel = 'Solicitudes';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'solicitudes';

    public static function canAccess(): bool
    {
        $usuario = Filament::auth()->user();

        return $usuario instanceof User && $usuario->puedeEditarDatos();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    /** El contador del menú: las que faltan por atender. */
    public static function getNavigationBadge(): ?string
    {
        try {
            $pendientes = Solicitud::query()->pendientes()->count();
        } catch (\Throwable) {
            return null;
        }

        return $pendientes > 0 ? (string) $pendientes : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Sin atender';
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Quién escribe')
                ->columns(2)
                ->schema([
                    TextEntry::make('nombre')->label('Nombre'),
                    TextEntry::make('telefono')->label('Teléfono')->copyable(),
                    TextEntry::make('localidad')->label('Comunidad o localidad'),
                    TextEntry::make('tema')->label('Tema'),
                ]),

            Section::make('Qué necesita')
                ->schema([
                    TextEntry::make('descripcion')->label('Descripción')->columnSpanFull(),
                ]),

            Section::make('Seguimiento')
                ->columns(2)
                ->schema([
                    TextEntry::make('atendida_en')
                        ->label('Atendida el')
                        ->dateTime('j M Y · H:i')
                        ->placeholder('Sin atender'),
                    TextEntry::make('notas')->label('Notas internas')->placeholder('Sin notas'),
                ]),

            // La prueba de que esta fila puede existir: cuándo se aceptó el
            // aviso de privacidad y qué versión.
            Section::make('Consentimiento')
                ->columns(3)
                ->schema([
                    TextEntry::make('created_at')->label('Recibida el')->dateTime('j M Y · H:i'),
                    TextEntry::make('consentimiento_en')->label('Aceptó el aviso el')->dateTime('j M Y · H:i'),
                    TextEntry::make('aviso_version')->label('Versión del aviso'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('Recibida')
                    ->dateTime('j M Y · H:i')
                    ->sortable(),

                TextColumn::make('nombre')->label('Nombre')->searchable()->wrap(),

                TextColumn::make('localidad')->label('Localidad')->searchable()->toggleable(),

                TextColumn::make('tema')->label('Tema')->badge()->color('gray'),

                TextColumn::make('telefono')->label('Teléfono')->copyable()->toggleable(),

                TextColumn::make('atendida_en')
                    ->label('Estado')
                    ->badge()
                    ->getStateUsing(fn (Solicitud $record): string => $record->estaAtendida() ? 'Atendida' : 'Sin atender')
                    ->color(fn (string $state): string => $state === 'Atendida' ? 'success' : 'warning'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                TernaryFilter::make('atendida')
                    ->label('Estado')
                    ->placeholder('Todas')
                    ->trueLabel('Atendidas')
                    ->falseLabel('Sin atender')
                    ->queries(
                        true: fn (Builder $q) => $q->whereNotNull('atendida_en'),
                        false: fn (Builder $q) => $q->whereNull('atendida_en'),
                        blank: fn (Builder $q) => $q,
                    ),
                SelectFilter::make('tema')
                    ->label('Tema')
                    ->options(array_combine(Solicitud::TEMAS, Solicitud::TEMAS)),
            ])
            ->recordActions([
                ViewAction::make()->label('Ver'),

                // Marcar como atendida, con una nota interna opcional.
                Action::make('atender')
                    ->label('Marcar atendida')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Solicitud $record): bool => ! $record->estaAtendida())
                    ->schema([
                        Textarea::make('notas')
                            ->label('Nota interna (opcional)')
                            ->rows(3)
                            ->maxLength(2000)
                            ->helperText('Qué se hizo o a quién se canalizó. No la ve la persona.'),
                    ])
                    ->action(function (Solicitud $record, array $data): void {
                        $record->update([
                            'atendida_en' => now(),
                            'notas' => filled($data['notas'] ?? null) ? (string) $data['notas'] : $record->notas,
                        ]);
                    }),

                Action::make('reabrir')
                    ->label('Volver a pendiente')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('gray')
                    ->visible(fn (Solicitud $record): bool => $record->estaAtendida())
                    ->requiresConfirmation()
                    ->action(fn (Solicitud $record) => $record->update(['atendida_en' => null])),

                DeleteAction::make()
                    ->modalDescription('Se borra de forma definitiva. Es lo que hay que hacer cuando alguien pide que se borren sus datos.'),
            ])
            ->headerActions([
                Action::make('exportar')
                    ->label('Exportar a CSV')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalHeading('Exportar las solicitudes')
                    ->modalDescription('El archivo lleva datos personales de terceros. No lo subas al repositorio ni lo mandes por un canal que no controles, y bórralo cuando ya no lo necesites.')
                    ->action(fn (): StreamedResponse => static::exportarCsv()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label('Borrar')
                        ->modalDescription('Se borran de forma definitiva.'),
                ]),
            ])
            ->emptyStateHeading('Todavía no llega ninguna solicitud')
            ->emptyStateDescription('Aquí aparece lo que envían las personas desde el formulario «Queremos escucharte» de la portada.');
    }

    private static function exportarCsv(): StreamedResponse
    {
        $nombre = 'solicitudes-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function (): void {
            $salida = fopen('php://output', 'w');

            // BOM: Excel abre los acentos bien.
            fwrite($salida, "\xEF\xBB\xBF");

            fputcsv($salida, [
                'Recibida', 'Nombre', 'Localidad', 'Teléfono', 'Tema', 'Descripción',
                'Atendida', 'Notas', 'Consentimiento', 'Versión del aviso',
            ]);

            Solicitud::query()
                ->orderByDesc('created_at')
                ->cursor()
                ->each(function (Solicitud $solicitud) use ($salida): void {
                    fputcsv($salida, array_map([self::class, 'celdaSegura'], [
                        $solicitud->created_at?->format('Y-m-d H:i'),
                        $solicitud->nombre,
                        $solicitud->localidad,
                        $solicitud->telefono,
                        $solicitud->tema,
                        $solicitud->descripcion,
                        $solicitud->atendida_en?->format('Y-m-d H:i'),
                        $solicitud->notas,
                        $solicitud->consentimiento_en?->format('Y-m-d H:i'),
                        $solicitud->aviso_version,
                    ]));
                });

            fclose($salida);
        }, $nombre, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Lo escribió alguien de fuera: una celda que empieza por = + - @ sería una
     * FÓRMULA al abrir el archivo en Excel. Se le antepone un apóstrofo.
     */
    public static function celdaSegura(mixed $valor): string
    {
        $texto = (string) ($valor ?? '');

        return preg_match('/^[=+\-@\t\r]/', $texto) === 1 ? "'".$texto : $texto;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSolicitudes::route('/'),
        ];
    }
}
