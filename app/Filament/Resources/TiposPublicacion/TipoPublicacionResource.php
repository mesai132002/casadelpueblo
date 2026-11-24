<?php

namespace App\Filament\Resources\TiposPublicacion;

use App\Filament\Resources\TiposPublicacion\Pages\ListTiposPublicacion;
use App\Models\Publicacion;
use App\Models\TipoPublicacion;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

/**
 * Los tipos de noticia o actividad: Noticia, Encuentro comunitario, Jornada
 * informativa, Reunión vecinal, Seguimiento de gestiones… y los que hagan falta.
 *
 * Eran cinco constantes en el código y ahora son una tabla, porque el encargo
 * pide poder renombrarlos, añadirlos y quitarlos desde el panel: un rótulo que
 * hay que pedirle a un programador no es contenido, y esto es contenido.
 *
 * TODO SE HACE EN LA MISMA PANTALLA, en modales, y un tipo
 * son tres campos, y darle su propia página de alta y otra de edición sería
 * tres clics para escribir dos palabras.
 *
 * LA CLAVE ES LO QUE NO SE TOCA. `publicaciones.tipo` guarda la clave
 * ('encuentro'), no el nombre; por eso el nombre se cambia sin mover una fila
 * de publicaciones, y por eso la clave se protege una vez creada.
 */
class TipoPublicacionResource extends Resource
{
    protected static ?string $model = TipoPublicacion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $modelLabel = 'tipo';

    protected static ?string $pluralModelLabel = 'tipos de noticia o actividad';

    protected static string|\UnitEnum|null $navigationGroup = 'Noticias y actividades';

    protected static ?int $navigationSort = 22;

    protected static ?string $recordTitleAttribute = 'nombre';

    protected static ?string $slug = 'tipos-de-publicacion';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nombre')
                ->label('Nombre')
                ->required()
                ->maxLength(80)
                ->live(onBlur: true)
                ->afterStateUpdated(function (?string $state, callable $set, ?TipoPublicacion $record): void {
                    if ($record === null) {
                        $set('clave', Str::slug((string) $state));
                    }
                })
                ->helperText('Es lo que se lee en el sitio. Se puede cambiar cuando se quiera.'),

            /*
             * LA CLAVE SE BLOQUEA AL EDITAR, y es la decisión importante de esta
             * pantalla. Cada publicación guarda esta clave en su columna `tipo`;
             * cambiarla aquí dejaría a todas las que la usan apuntando a un tipo
             * que ya no existe, y sin ningún aviso. Renombrar el NOMBRE hace lo
             * que quien edita quiere —cambiar el rótulo— sin ese efecto.
             *
             * Además aparece en la dirección del filtro
             * (/noticias?tipo=encuentro), que puede circular.
             */
            TextInput::make('clave')
                ->label('Clave')
                ->required()
                ->unique(ignoreRecord: true)
                ->maxLength(60)
                ->disabled(fn (?TipoPublicacion $record): bool => $record !== null)
                ->dehydrated()
                ->helperText(fn (?TipoPublicacion $record): string => $record === null
                    ? 'Se propone sola al escribir el nombre. Aparece en la dirección del filtro y no se podrá cambiar después.'
                    : 'No se cambia: es lo que guarda cada publicación de este tipo, y cambiarla las dejaría huérfanas.'),

            TextInput::make('orden')
                ->label('Orden')
                ->numeric()
                ->step(1)
                ->default(0)
                ->helperText('Número menor, más a la izquierda en los filtros del listado.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nombre')->label('Tipo')->searchable()->sortable(),
                TextColumn::make('clave')->label('Clave')->color('gray'),
                TextColumn::make('orden')->label('Orden')->sortable(),

                /*
                 * CUÁNTAS PUBLICACIONES LO USAN. No se puede contar con
                 * ->counts(), porque no hay relación: la publicación guarda la
                 * clave en una columna de texto, no una clave foránea. Se cuenta
                 * a mano, y es el dato que hace falta para decidir si borrar.
                 */
                TextColumn::make('publicaciones')
                    ->label('Publicaciones')
                    ->state(fn (TipoPublicacion $registro): int => Publicacion::query()
                        ->where('tipo', $registro->clave)
                        ->count()),
            ])
            ->defaultSort('orden')
            ->recordActions([
                EditAction::make()
                    ->after(fn () => TipoPublicacion::olvidar()),

                /*
                 * BORRAR UN TIPO NO BORRA NINGUNA PUBLICACIÓN, y hay que decirlo
                 * aquí porque desde el botón no se adivina. Las que lo usaban
                 * conservan su clave y el sitio les enseña la clave humanizada
                 * hasta que alguien las mueva a otro tipo.
                 *
                 * La alternativa —una clave foránea en cascada— habría borrado
                 * publicaciones al borrar un rótulo, que es exactamente lo que
                 * no puede pasar.
                 */
                DeleteAction::make()
                    ->modalDescription(fn (TipoPublicacion $registro): string => sprintf(
                        'Las %d publicaciones de este tipo NO se borran. Se quedan con el rótulo «%s» hasta que alguien las mueva a otro tipo.',
                        Publicacion::query()->where('tipo', $registro->clave)->count(),
                        Str::ucfirst(str_replace(['_', '-'], ' ', $registro->clave)),
                    ))
                    ->after(fn () => TipoPublicacion::olvidar()),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Nuevo tipo')
                    ->after(fn () => TipoPublicacion::olvidar()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->after(fn () => TipoPublicacion::olvidar()),
                ]),
            ])
            ->emptyStateHeading('No hay ningún tipo de publicación')
            ->emptyStateDescription('Sin tipos, el sitio usa los de fábrica: Noticia, Encuentro comunitario, Jornada informativa, Reunión vecinal y Seguimiento de gestiones.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTiposPublicacion::route('/'),
        ];
    }
}
