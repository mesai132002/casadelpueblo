<?php

namespace App\Filament\Resources\Diapositivas\Pages;

use App\Filament\Resources\Diapositivas\DiapositivaResource;
use Filament\Resources\Pages\CreateRecord;

class CreateDiapositiva extends CreateRecord
{
    protected static string $resource = DiapositivaResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return DiapositivaResource::valoresParaGuardar($data);
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
