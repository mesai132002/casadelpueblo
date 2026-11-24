<?php

namespace App\Filament\Resources\Usuarios;

use App\Filament\Resources\Usuarios\Pages\ListUsuarios;
use App\Models\User;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;

/**
 * Quién entra al panel.
 *
 * Dos roles y nada más (App\Models\User), sin paquetes de permisos:
 *
 *   superadmin  todo: cualquier texto del sitio, las cuentas y las descargas.
 *   admin       los datos: noticias y actividades, carrusel, Datos de la
 *               Casa y solicitudes.
 *
 * Solo el superadmin ve esta pantalla.
 */
class UsuarioResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $modelLabel = 'cuenta';

    protected static ?string $pluralModelLabel = 'cuentas';

    protected static ?string $navigationLabel = 'Cuentas';

    protected static string|\UnitEnum|null $navigationGroup = 'Superadmin';

    protected static ?int $navigationSort = 20;

    protected static ?string $recordTitleAttribute = 'name';

    public static function canAccess(): bool
    {
        $usuario = Filament::auth()->user();

        return $usuario instanceof User && $usuario->esSuperadmin();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label('Nombre')
                ->required()
                ->maxLength(120),

            TextInput::make('email')
                ->label('Correo')
                ->email()
                ->required()
                ->unique(ignoreRecord: true)
                ->maxLength(180),

            Select::make('rol')
                ->label('Rol')
                ->options(User::ROLES)
                ->default(User::ROL_ADMIN)
                ->required(),

            TextInput::make('password')
                ->label('Contraseña')
                ->password()
                ->revealable()
                ->minLength(12)
                // Obligatoria solo al CREAR. Al editar, en blanco significa
                // «déjala como está»: si no, editar el nombre de alguien le
                // cambiaría la contraseña sin querer.
                ->required(fn (string $operation): bool => $operation === 'create')
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->dehydrateStateUsing(fn (string $state): string => Hash::make($state))
                ->helperText('Mínimo 12 caracteres. Al editar, déjala vacía para no cambiarla.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nombre')->searchable()->sortable(),
                TextColumn::make('email')->label('Correo')->searchable(),
                TextColumn::make('rol')
                    ->label('Rol')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === User::ROL_SUPERADMIN ? 'Superadmin' : 'Admin')
                    ->color(fn (string $state): string => $state === User::ROL_SUPERADMIN ? 'warning' : 'gray'),
                TextColumn::make('created_at')->label('Alta')->date('j M Y')->sortable(),
            ])
            ->defaultSort('name')
            ->recordActions([
                EditAction::make(),
                // Nadie puede borrar su propia cuenta: dejaría el panel sin
                // quien lo administre si es el único superadmin.
                DeleteAction::make()
                    ->visible(fn (User $record): bool => $record->getKey() !== Filament::auth()->id()),
            ])
            ->headerActions([
                CreateAction::make()->label('Nueva cuenta'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsuarios::route('/'),
        ];
    }
}
