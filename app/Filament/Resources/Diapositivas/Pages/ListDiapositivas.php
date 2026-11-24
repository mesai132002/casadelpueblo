<?php

namespace App\Filament\Resources\Diapositivas\Pages;

use App\Filament\Resources\Diapositivas\DiapositivaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDiapositivas extends ListRecords
{
    protected static string $resource = DiapositivaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Añadir imagen'),
        ];
    }
}
