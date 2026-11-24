<?php

namespace App\Filament\Resources\Diapositivas;

use App\Filament\Resources\Diapositivas\Pages\CreateDiapositiva;
use App\Filament\Resources\Diapositivas\Pages\EditDiapositiva;
use App\Filament\Resources\Diapositivas\Pages\ListDiapositivas;
use App\Models\Diapositiva;
use App\Models\Publicacion;
use App\Models\User;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

/**
 * EL CARRUSEL de la portada (entre el título y «Un espacio abierto para
 * nuestra gente»). Lo llenan los dos roles.
 *
 * Cada imagen lleva:
 *   · su TÍTULO, que sale encima de la imagen;
 *   · su DESCRIPCIÓN, que sale cuando alguien la abre;
 *   · opcionalmente un BOTÓN en la imagen abierta, que lleva a una sección de
 *     la portada, a una noticia o actividad, o a otra página de fuera.
 *
 * El destino se guarda en dos columnas (destino_tipo y destino_valor); en el
 * formulario son tres campos distintos según el tipo, para no pedirle a nadie
 * que escriba «#contacto» o el número de una noticia. Las dos conversiones
 * viven aquí abajo: valoresParaGuardar() y valoresParaMostrar().
 *
 * Pinta: modules/casadelpueblo/resources/views/partials/carrusel.blade.php
 */
class DiapositivaResource extends Resource
{
    protected static ?string $model = Diapositiva::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static ?string $modelLabel = 'imagen del carrusel';

    protected static ?string $pluralModelLabel = 'carrusel';

    protected static ?string $navigationLabel = 'Carrusel';

    protected static ?int $navigationSort = 15;

    protected static ?string $recordTitleAttribute = 'titulo';

    protected static ?string $slug = 'carrusel';

    /**
     * Las secciones de la portada a las que puede llevar el botón: ancla =>
     * nombre. Son las anclas de modules/casadelpueblo/resources/views/inicio.blade.php.
     *
     * @var array<string, string>
     */
    public const SECCIONES = [
        'inicio' => 'Inicio (arriba del todo)',
        'quienes-somos' => 'Quiénes somos',
        'atencion-ciudadana' => 'Atención ciudadana',
        'gestion-comunitaria' => 'Gestión comunitaria (localidades)',
        'noticias' => 'Noticias y actividades',
        'contacto' => 'Contacto («Estamos cerca de ti»)',
        'escuchanos' => 'Formulario «Queremos escucharte»',
    ];

    public static function canAccess(): bool
    {
        $usuario = Filament::auth()->user();

        return $usuario instanceof User && $usuario->puedeEditarDatos();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 2])
            ->components([
                Section::make('La imagen')
                    ->schema([
                        /*
                         * ->comprimir() LO PRIMERO (registra un afterStateUpdated
                         * y Filament los ejecuta en orden). Lista blanca explícita:
                         * `image/*` dejaría pasar SVG, que es texto ejecutable.
                         * En el servidor se guarda en public/media/servidor/…,
                         * una carpeta que git ignora (no choca con un git pull).
                         */
                        FileUpload::make('imagen')
                            ->comprimir()
                            ->label('Imagen')
                            ->required()
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->imageEditor()
                            ->imageEditorAspectRatios([null, '16:9', '16:7', '4:3'])
                            ->disk('public')
                            ->directory(fn (): string => app()->environment('production') ? 'servidor/carrusel' : 'carrusel')
                            ->maxSize(5120)
                            ->openable()
                            ->imagePreviewHeight('160')
                            ->helperText('Apaisada, de 1600 px de ancho o más (16:7 en escritorio; en el teléfono se ve más alta y se recorta a los lados). JPG, PNG o WebP, hasta 5 MB. Se comprime sola.'),

                        TextInput::make('titulo')
                            ->label('Título (sale encima de la imagen)')
                            ->required()
                            ->maxLength(160),

                        Textarea::make('descripcion')
                            ->label('Descripción (sale al abrir la imagen)')
                            ->rows(4)
                            ->maxLength(1500)
                            ->helperText('Opcional. Se lee cuando alguien toca la imagen y se abre en grande.'),

                        TextInput::make('texto_alternativo')
                            ->label('Qué se ve en la imagen (para lectores de pantalla)')
                            ->maxLength(200)
                            ->helperText('Opcional. Vacío = se usa el título.'),
                    ]),

                Section::make('El botón de la imagen abierta')
                    ->description('Opcional: a dónde lleva el botón que sale debajo de la descripción.')
                    ->schema([
                        Select::make('destino_tipo')
                            ->label('A dónde lleva')
                            ->options(Diapositiva::DESTINOS)
                            ->default(Diapositiva::DESTINO_NINGUNO)
                            ->required()
                            ->live(),

                        Select::make('destino_seccion')
                            ->label('Sección de la portada')
                            ->options(self::SECCIONES)
                            ->visible(fn (Get $get): bool => $get('destino_tipo') === Diapositiva::DESTINO_SECCION)
                            ->required(fn (Get $get): bool => $get('destino_tipo') === Diapositiva::DESTINO_SECCION),

                        Select::make('destino_noticia')
                            ->label('Noticia o actividad')
                            ->options(fn (): array => Publicacion::query()
                                ->orderByDesc('publicada_en')
                                ->pluck('titulo', 'id')
                                ->all())
                            ->searchable()
                            ->visible(fn (Get $get): bool => $get('destino_tipo') === Diapositiva::DESTINO_NOTICIA)
                            ->required(fn (Get $get): bool => $get('destino_tipo') === Diapositiva::DESTINO_NOTICIA)
                            ->helperText('Mientras esté en borrador, el botón no sale.'),

                        TextInput::make('destino_url')
                            ->label('Dirección completa')
                            ->placeholder('https://…')
                            ->url()
                            ->maxLength(500)
                            ->visible(fn (Get $get): bool => $get('destino_tipo') === Diapositiva::DESTINO_URL)
                            ->required(fn (Get $get): bool => $get('destino_tipo') === Diapositiva::DESTINO_URL)
                            ->helperText('Se abre en otra pestaña.'),

                        TextInput::make('destino_rotulo')
                            ->label('Texto del botón')
                            ->maxLength(80)
                            ->placeholder('Ver más')
                            ->visible(fn (Get $get): bool => $get('destino_tipo') !== Diapositiva::DESTINO_NINGUNO)
                            ->helperText('Opcional. Vacío = «Ver más», «Leer la noticia» o «Abrir el enlace».'),
                    ]),

                Section::make('En la portada')
                    ->columns(2)
                    ->schema([
                        Toggle::make('activa')
                            ->label('Se ve en la portada')
                            ->default(true),

                        TextInput::make('orden')
                            ->label('Posición')
                            ->numeric()
                            ->minValue(0)
                            ->default(fn (): int => (int) Diapositiva::query()->max('orden') + 1)
                            ->helperText('Menor = antes. También se ordena arrastrando en la lista.'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('orden')
            ->defaultSort('orden')
            ->columns([
                ImageColumn::make('imagen')->label('Imagen')->disk('public')->imageHeight(56),
                TextColumn::make('titulo')->label('Título')->searchable()->wrap(),
                TextColumn::make('destino_tipo')
                    ->label('Botón')
                    ->formatStateUsing(fn (string $state): string => Diapositiva::DESTINOS[$state] ?? $state)
                    ->color('gray'),
                ToggleColumn::make('activa')->label('Se ve'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->modalDescription('Se borra la imagen y su archivo, para siempre.'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ])
            ->emptyStateHeading('El carrusel está vacío')
            ->emptyStateDescription('Mientras no haya ninguna imagen activa, la banda del carrusel no sale en la portada.');
    }

    /**
     * Del formulario a las columnas: el campo del tipo elegido pasa a
     * `destino_valor`, y los otros dos se tiran.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function valoresParaGuardar(array $data): array
    {
        $tipo = (string) ($data['destino_tipo'] ?? Diapositiva::DESTINO_NINGUNO);

        $data['destino_valor'] = match ($tipo) {
            Diapositiva::DESTINO_SECCION => (string) ($data['destino_seccion'] ?? ''),
            Diapositiva::DESTINO_NOTICIA => (string) ($data['destino_noticia'] ?? ''),
            Diapositiva::DESTINO_URL => trim((string) ($data['destino_url'] ?? '')),
            default => null,
        };

        if ($tipo === Diapositiva::DESTINO_NINGUNO) {
            $data['destino_rotulo'] = null;
        }

        unset($data['destino_seccion'], $data['destino_noticia'], $data['destino_url']);

        return $data;
    }

    /**
     * De las columnas al formulario.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function valoresParaMostrar(array $data): array
    {
        $valor = (string) ($data['destino_valor'] ?? '');

        $data['destino_seccion'] = $data['destino_tipo'] === Diapositiva::DESTINO_SECCION ? $valor : null;
        $data['destino_noticia'] = $data['destino_tipo'] === Diapositiva::DESTINO_NOTICIA && $valor !== '' ? (int) $valor : null;
        $data['destino_url'] = $data['destino_tipo'] === Diapositiva::DESTINO_URL ? $valor : null;

        return $data;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDiapositivas::route('/'),
            'create' => CreateDiapositiva::route('/crear'),
            'edit' => EditDiapositiva::route('/{record}/editar'),
        ];
    }
}
