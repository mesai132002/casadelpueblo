<?php

namespace App\Contenido\Bloques;

use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor\RichContentCustomBlock;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use CasaDelPueblo\Sitio\Data\Catalogo;

/**
 * UN BOTÓN DE CONTACTO O DE RED EN MEDIO DEL TEXTO (2026-10-26).
 *
 * «Botones para redireccionar a correo, WhatsApp o red social», y que las
 * menciones de contacto sean VARIABLES: el botón no guarda el número ni la
 * dirección, guarda la VÍA (whatsapp, correo, youtube…). Al pintar se lee del
 * panel (General · Contacto y General · Redes), así que cambiar el número
 * cambia todos los botones de todas las publicaciones.
 *
 * Para meterlo como TEXTO dentro de un párrafo (un enlace, no un botón) está el
 * otro desplegable del editor, «Vínculos de red/contacto»: ver
 * App\Contenido\CuerpoRico::valoresDeVinculos().
 *
 * UNA VÍA SIN CONFIGURAR NO PINTA NADA: un botón «YouTube» que abre la portada
 * de YouTube es peor que no tenerlo (Catalogo::vinculo()).
 */
class ContactoBloque extends RichContentCustomBlock
{
    /** @var array<string, string> */
    public const ESTILOS = [
        'dorado' => 'Botón dorado (el principal)',
        'linea' => 'Botón de contorno',
        'enlace' => 'Enlace con flecha',
    ];

    /** @var array<string, string> */
    public const ALINEACIONES = [
        'izquierda' => 'A la izquierda',
        'centro' => 'Centrado',
    ];

    public static function getId(): string
    {
        return 'contacto';
    }

    public static function getLabel(): string
    {
        return 'Botón de contacto o red';
    }

    public static function configureEditorAction(Action $action): Action
    {
        return $action
            ->modalHeading('Botón de contacto')
            ->modalDescription('El botón lleva a la vía elegida con la dirección que diga «Datos de la Casa» (WhatsApp, correo, Facebook) o al formulario de la portada.')
            ->schema([
                Select::make('via')
                    ->label('A dónde lleva')
                    ->options(array_map(static fn (array $v): string => $v['rotulo'], Catalogo::vinculosDeContacto()))
                    ->default('formulario')
                    ->required(),

                TextInput::make('texto')
                    ->label('Texto del botón')
                    ->maxLength(80)
                    ->placeholder('Vacío = «Escríbenos por WhatsApp», «Síguenos en YouTube»…'),

                Select::make('estilo')
                    ->label('Aspecto')
                    ->options(self::ESTILOS)
                    ->default('dorado')
                    ->required(),

                Select::make('alineacion')
                    ->label('Posición')
                    ->options(self::ALINEACIONES)
                    ->default('izquierda')
                    ->required(),
            ]);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public static function getPreviewLabel(array $config): string
    {
        $vias = Catalogo::vinculosDeContacto();

        return 'Botón · '.($vias[$config['via'] ?? '']['rotulo'] ?? 'contacto');
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public static function toPreviewHtml(array $config): ?string
    {
        return '<p style="padding:10px 14px;display:inline-block;border-radius:6px;background:#C99A2E;color:#04173A;font-weight:600">'
            .e(self::texto($config)).'</p>';
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $data
     */
    public static function toHtml(array $config, array $data): ?string
    {
        $via = (string) ($config['via'] ?? '');
        $vinculo = Catalogo::vinculo($via);

        if ($vinculo['url'] === '') {
            return '';
        }

        $estilo = array_key_exists($config['estilo'] ?? '', self::ESTILOS) ? (string) $config['estilo'] : 'dorado';
        $alineacion = array_key_exists($config['alineacion'] ?? '', self::ALINEACIONES) ? (string) $config['alineacion'] : 'izquierda';

        return view('contenido.bloques.contacto', [
            'url' => $vinculo['url'],
            'externo' => $vinculo['externo'],
            'texto' => self::texto($config),
            'estilo' => $estilo,
            'alineacion' => $alineacion,
        ])->render();
    }

    /**
     * El texto del botón: el escrito, o uno por vía.
     *
     * @param  array<string, mixed>  $config
     */
    private static function texto(array $config): string
    {
        $escrito = trim((string) ($config['texto'] ?? ''));

        if ($escrito !== '') {
            return $escrito;
        }

        return match ((string) ($config['via'] ?? '')) {
            'whatsapp' => 'Escríbenos por WhatsApp',
            'correo' => 'Escríbenos un correo',
            'formulario' => 'Comparte tu solicitud',
            'facebook' => 'Síguenos en Facebook',
            'whatsapp_canal', 'youtube', 'instagram', 'linkedin', 'tiktok', 'x', 'telefono' => 'Contáctanos',
            default => 'Contáctanos',
        };
    }
}
