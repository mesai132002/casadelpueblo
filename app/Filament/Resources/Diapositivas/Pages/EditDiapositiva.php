<?php

namespace App\Filament\Resources\Diapositivas\Pages;

use App\Filament\Resources\Diapositivas\DiapositivaResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDiapositiva extends EditRecord
{
    protected static string $resource = DiapositivaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->modalDescription('Se borra la imagen y su archivo, para siempre.'),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return DiapositivaResource::valoresParaMostrar($data);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return DiapositivaResource::valoresParaGuardar($data);
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
