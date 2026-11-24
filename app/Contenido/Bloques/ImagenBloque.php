<?php

namespace App\Contenido\Bloques;

use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\RichEditor\RichContentCustomBlock;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\Storage;

/**
 * UNA IMAGEN EN MEDIO DEL TEXTO DE UNA PUBLICACIÓN (2026-10-26).
 *
 * «Poder poner imágenes en medio del texto de cualquier publicación, como una
 * página de noticias profesional; casi siempre son ilustrativas o gráficas, así
 * que opciones para colocarlas de distintas formas y recortar cómo se ven sin
 * que desentonen.»
 *
 * Se inserta desde el editor: botón «Bloques» → «Imagen». Lo que se guarda es
 * la CONFIGURACIÓN (qué imagen, dónde, con qué recorte); la figura la pinta
 * resources/views/contenido/bloques/imagen.blade.php. Así todas las figuras
 * del sitio tienen el mismo dibujo y cambiarlo es cambiar un archivo.
 *
 * ─────────────────────────────────────────────────────────────────────────
 * LAS OPCIONES, Y POR QUÉ ESTAS
 * ─────────────────────────────────────────────────────────────────────────
 * COLOCACIÓN   ancho del texto · más ancha que el texto · mediana centrada ·
 *              a la izquierda o a la derecha con el texto alrededor. En el
 *              teléfono las cinco ocupan el ancho: no cabe texto al lado.
 * PROPORCIÓN   la original, o 16:9 · 4:3 · 1:1 · 3:4. Con una fija, la imagen
 *              se ENCUADRA en esa forma —se elige la zona que manda— o se
 *              enseña ENTERA sobre la trama de la casa. El archivo NO se
 *              recorta al subirlo (además está el editor de imagen, que sí
 *              recorta, para quien lo quiera).
 * PIE Y FUENTE debajo, en pequeño: una gráfica sin fuente no se publica.
 * AMPLIAR      la misma vista a pantalla completa del resto del sitio
 *              (imagen-zoom.js), con acercamiento: las gráficas tienen letra.
 *
 * DÓNDE SE GUARDA EL ARCHIVO: en el disco público, carpeta `publicaciones`
 * (o `servidor/publicaciones` si se sube en el panel del servidor, que git
 * ignora: ver App\Respaldo\RutaDeMedios).
 */
class ImagenBloque extends RichContentCustomBlock
{
    /** @var array<string, string> */
    public const COLOCACIONES = [
        'texto' => 'Al ancho del texto',
        'ancha' => 'Más ancha que el texto (solo escritorio)',
        'centrada' => 'Mediana, centrada',
        'izquierda' => 'A la izquierda, con el texto alrededor',
        'derecha' => 'A la derecha, con el texto alrededor',
    ];

    /** @var array<string, string> */
    public const PROPORCIONES = [
        'original' => 'La original, sin recortar',
        '16-9' => '16:9 · apaisada',
        '4-3' => '4:3',
        '1-1' => '1:1 · cuadrada',
        '3-4' => '3:4 · vertical',
    ];

    /** @var array<string, string> */
    public const ENCUADRES = [
        'centro' => 'El centro',
        'arriba' => 'La parte de arriba',
        'abajo' => 'La parte de abajo',
        'izquierda' => 'El lado izquierdo',
        'derecha' => 'El lado derecho',
    ];

    public static function getId(): string
    {
        return 'imagen';
    }

    public static function getLabel(): string
    {
        return 'Imagen o gráfica';
    }

    public static function configureEditorAction(Action $action): Action
    {
        return $action
            ->modalHeading('Imagen o gráfica')
            ->modalDescription('Se pinta con el mismo dibujo en todas las publicaciones. Elige dónde va y cómo se encuadra; el archivo se guarda entero.')
            ->schema([
                FileUpload::make('imagen')
                    ->comprimir()
                    ->label('Imagen')
                    ->image()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->imageEditor()
                    ->imageEditorAspectRatios([null, '16:9', '4:3', '1:1', '3:4'])
                    ->disk('public')
                    ->directory(fn (): string => app()->environment('production') ? 'servidor/publicaciones' : 'publicaciones')
                    ->maxSize(4096)
                    ->required()
                    ->helperText('JPG, PNG o WebP, hasta 4 MB. Mejor de 1600 px de ancho o más.'),

                TextInput::make('alt')
                    ->label('Qué se ve (texto alternativo)')
                    ->required()
                    ->maxLength(200)
                    ->helperText('Lo lee quien no ve la imagen, y Google. Una frase: «Mapa de participación por sección en Xalapa».'),

                Select::make('colocacion')
                    ->label('Colocación')
                    ->options(self::COLOCACIONES)
                    ->default('texto')
                    ->required(),

                Select::make('proporcion')
                    ->label('Forma')
                    ->options(self::PROPORCIONES)
                    ->default('original')
                    ->live()
                    ->required(),

                Select::make('encuadre')
                    ->label('Qué parte manda al encuadrar')
                    ->options(self::ENCUADRES)
                    ->default('centro')
                    ->visible(fn (Get $get): bool => ($get('proporcion') ?? 'original') !== 'original'),

                Toggle::make('entera')
                    ->label('Enseñarla entera dentro de la forma (sin cortar), sobre la trama de la casa')
                    ->helperText('Para gráficas y carteles con texto: así no se corta ningún dato.')
                    ->visible(fn (Get $get): bool => ($get('proporcion') ?? 'original') !== 'original'),

                TextInput::make('pie')
                    ->label('Pie de foto')
                    ->maxLength(300),

                TextInput::make('fuente')
                    ->label('Fuente o crédito')
                    ->maxLength(200)
                    ->helperText('«Fuente: INE, cómputos distritales 2024». Una gráfica sin fuente no se publica.'),

                Toggle::make('ampliable')
                    ->label('Se puede ampliar al pulsarla')
                    ->default(true),
            ]);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public static function getPreviewLabel(array $config): string
    {
        $colocacion = self::COLOCACIONES[$config['colocacion'] ?? 'texto'] ?? 'Imagen';

        return 'Imagen · '.mb_strtolower($colocacion);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public static function toPreviewHtml(array $config): ?string
    {
        $url = self::url($config);

        if ($url === '') {
            return '<p style="padding:12px;color:#6b7280">Imagen sin archivo</p>';
        }

        return '<img src="'.e($url).'" alt="" style="max-height:160px;width:auto;border-radius:6px">';
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $data
     */
    public static function toHtml(array $config, array $data): ?string
    {
        $url = self::url($config);

        if ($url === '') {
            return '';
        }

        $proporcion = array_key_exists($config['proporcion'] ?? '', self::PROPORCIONES) ? (string) $config['proporcion'] : 'original';

        return view('contenido.bloques.imagen', [
            'url' => $url,
            'alt' => (string) ($config['alt'] ?? ''),
            'colocacion' => array_key_exists($config['colocacion'] ?? '', self::COLOCACIONES) ? (string) $config['colocacion'] : 'texto',
            'proporcion' => $proporcion,
            'encuadre' => array_key_exists($config['encuadre'] ?? '', self::ENCUADRES) ? (string) $config['encuadre'] : 'centro',
            'entera' => $proporcion !== 'original' && (bool) ($config['entera'] ?? false),
            'pie' => trim((string) ($config['pie'] ?? '')),
            'fuente' => trim((string) ($config['fuente'] ?? '')),
            'ampliable' => (bool) ($config['ampliable'] ?? true),
        ])->render();
    }

    /**
     * La dirección de la imagen, o vacío si el archivo ya no está (un hueco
     * roto en medio de un artículo es peor que no tener imagen).
     *
     * @param  array<string, mixed>  $config
     */
    private static function url(array $config): string
    {
        $ruta = $config['imagen'] ?? null;

        // El campo de subida puede devolver la ruta o una lista con una.
        if (is_array($ruta)) {
            $ruta = reset($ruta) ?: null;
        }

        if (! is_string($ruta) || $ruta === '') {
            return '';
        }

        $disco = Storage::disk('public');

        return $disco->exists($ruta) ? $disco->url($ruta) : '';
    }
}
