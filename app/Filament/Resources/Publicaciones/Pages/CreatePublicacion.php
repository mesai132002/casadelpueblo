<?php

namespace App\Filament\Resources\Publicaciones\Pages;

use App\Filament\Resources\Publicaciones\PublicacionResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePublicacion extends CreateRecord
{
    protected static string $resource = PublicacionResource::class;

    /**
     * Quien crea la publicación queda como autor. Se hace aquí y no en el
     * formulario para que nadie pueda cambiarlo desde el navegador.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['creado_por'] = auth()->id();

        return $data;
    }
}
