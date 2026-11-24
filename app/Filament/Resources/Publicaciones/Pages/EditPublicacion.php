<?php

namespace App\Filament\Resources\Publicaciones\Pages;

use App\Filament\Campos\CamposDeFicha;
use App\Filament\Resources\Publicaciones\PublicacionResource;
use App\Filament\Resources\Publicaciones\Tables\PublicacionesTable;
use App\Models\Publicacion;
use Illuminate\Database\Eloquent\Model;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use App\Filament\Campos\BarraFijaDeEdicion;
use Filament\Resources\Pages\EditRecord;

class EditPublicacion extends EditRecord
{
    protected static string $resource = PublicacionResource::class;

    /*
     * 2026-11-12: «Guardar cambios», «Cancelar», «Ver en el sitio» y
     * «Compartir» en una barra pegada al pie de la ventana. Ver
     * App\Filament\Campos\BarraFijaDeEdicion. («Borrar» sigue arriba.)
     */
    use BarraFijaDeEdicion;

    public static bool $formActionsAreSticky = true;

    protected function getHeaderActions(): array
    {
        return [
            // Ver la publicación en el sitio. Solo cuando de verdad está
            // visible: un botón que lleva a un 404 es peor que no tenerlo.
            Action::make('ver')
                ->label('Ver en el sitio')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->url(fn (Publicacion $record): string => route('noticias.show', $record->slug), shouldOpenInNewTab: true)
                ->visible(fn (Publicacion $record): bool => $record->estado === Publicacion::ESTADO_PUBLICADA
                    && ($record->publicada_en === null || $record->publicada_en->isPast())),

            // Copiar el enlace (el corto si lo hay). Ver PublicacionesTable.
            PublicacionesTable::compartir(),

            // Qué se va con ella y quién la enlaza (2026-11-18).
            DeleteAction::make()
                ->modalDescription(fn (Model $record): string => CamposDeFicha::avisoAlBorrar($record)),
        ];
    }
}
