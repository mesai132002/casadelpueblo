<?php

namespace App\Filament\Resources\Publicaciones\Tables;

use App\Filament\Campos\CamposDeFicha;
use App\Models\Publicacion;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PublicacionesTable
{
    /**
     * «COMPARTIR»: copia el enlace de la ficha —el corto si lo hay—. Es la
     * acción común de las fichas (CamposDeFicha::compartir()).
     */
    public static function compartir(): Action
    {
        return CamposDeFicha::compartir();
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('titulo')
                    ->label('Título')
                    ->searchable()
                    ->wrap()
                    // La dirección, y el enlace corto si lo tiene (2026-10-26).
                    ->description(fn (Publicacion $registro): string => $registro->slug.(filled($registro->atajo) ? '  ·  /'.$registro->atajo : '')),

                TextColumn::make('tipo')
                    ->label('Tipo')
                    ->badge()
                    ->formatStateUsing(fn (Publicacion $registro): string => $registro->tipoLegible())
                    ->color('gray'),

                TextColumn::make('fecha_actividad')
                    ->label('Actividad')
                    ->dateTime('j M Y · H:i')
                    ->placeholder('—')
                    ->description(fn (Publicacion $registro): ?string => $registro->lugar)
                    ->toggleable(),

                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === Publicacion::ESTADO_PUBLICADA ? 'Publicada' : 'Borrador')
                    ->color(fn (string $state): string => $state === Publicacion::ESTADO_PUBLICADA ? 'success' : 'warning'),

                TextColumn::make('publicada_en')
                    ->label('Aparece')
                    ->dateTime('j M Y · H:i')
                    ->sortable()
                    // Una fecha futura se marca, porque es la respuesta al «está
                    // publicada y no la veo»: todavía no le toca.
                    ->description(fn (Publicacion $registro): ?string => $registro->publicada_en?->isFuture() ? 'Programada' : null),

                TextColumn::make('updated_at')
                    ->label('Última edición')
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('publicada_en', 'desc')
            ->filters([
                SelectFilter::make('tipo')
                    ->label('Tipo')
                    ->options(fn (): array => Publicacion::tipos()),

                SelectFilter::make('estado')
                    ->label('Estado')
                    ->options([
                        Publicacion::ESTADO_BORRADOR => 'Borrador',
                        Publicacion::ESTADO_PUBLICADA => 'Publicada',
                    ]),
            ])
            ->recordActions([
                self::compartir(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->modalDescription(CamposDeFicha::avisoAlBorrarVarias()),
                ]),
            ])
            ->emptyStateHeading('Todavía no hay noticias ni actividades')
            ->emptyStateDescription('Empieza por el título y el resumen: es lo que se lee en la lista de la portada. Una actividad lleva además su fecha y su lugar.');
    }
}
