<?php

namespace App\Filament\Resources\Publicaciones;

use App\Filament\Resources\Publicaciones\Pages\CreatePublicacion;
use App\Filament\Resources\Publicaciones\Pages\EditPublicacion;
use App\Filament\Resources\Publicaciones\Pages\ListPublicaciones;
use App\Filament\Resources\Publicaciones\Schemas\PublicacionForm;
use App\Filament\Resources\Publicaciones\Tables\PublicacionesTable;
use App\Models\Publicacion;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/**
 * NOTICIAS Y ACTIVIDADES (en el código, «publicaciones»): encuentros
 * comunitarios, jornadas informativas, reuniones vecinales, seguimiento de
 * gestiones… Salen en la sección #noticias de la portada, en /noticias y cada
 * una en su ficha /noticias/{slug}.
 *
 * Las editan los dos roles (superadmin y admin): es contenido de cantidad
 * variable, que se crea y se retira a diario.
 */
class PublicacionResource extends Resource
{
    protected static ?string $model = Publicacion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $modelLabel = 'noticia o actividad';

    protected static ?string $pluralModelLabel = 'noticias y actividades';

    protected static string|\UnitEnum|null $navigationGroup = 'Noticias y actividades';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'titulo';

    protected static ?string $navigationLabel = 'Noticias y actividades';

    // La dirección en el panel: /admin/noticias.
    protected static ?string $slug = 'noticias';

    public static function form(Schema $schema): Schema
    {
        return PublicacionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PublicacionesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPublicaciones::route('/'),
            'create' => CreatePublicacion::route('/crear'),
            'edit' => EditPublicacion::route('/{record}/editar'),
        ];
    }

    /**
     * El contador del menú son las que están EN BORRADOR, no el total: un
     * número que solo sube no dice nada, y lo que hay que mirar es lo que falta
     * por publicar.
     */
    public static function getNavigationBadge(): ?string
    {
        $borradores = Publicacion::query()->where('estado', Publicacion::ESTADO_BORRADOR)->count();

        return $borradores > 0 ? (string) $borradores : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Sin publicar';
    }
}
