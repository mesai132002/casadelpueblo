<?php

namespace Database\Seeders;

use App\Models\Diapositiva;
use App\Models\Publicacion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * EL CONTENIDO DE MUESTRA: lo justo para que la primera etapa se vea como el
 * boceto, y nada que no se pueda cambiar o borrar desde el panel.
 *
 *   · Las TRES entradas de «Noticias y actividades» del boceto, publicadas,
 *     con un texto neutro en lugar de los corchetes («[Fecha…]»).
 *   · TRES IMÁGENES DE EJEMPLO en el carrusel (dibujos sencillos con los
 *     colores del sitio). Sus originales están en database/muestras/carrusel
 *     y se copian al disco `public` —la tabla `archivos`, desde el
 *     2026-11-30— como carrusel/muestra-*.svg. Cada una con
 *     un destino distinto para enseñar lo que hace el botón: una sección, una
 *     noticia y ninguno.
 *
 * El admin las sustituye por fotos reales (panel → Carrusel) y por noticias de
 * verdad (panel → Noticias y actividades). No pisa nada que ya exista.
 */
class MuestraSeeder extends Seeder
{
    public function run(): void
    {
        $noticias = [
            [
                'slug' => 'proximo-encuentro-comunitario',
                'titulo' => 'Próximo encuentro comunitario',
                'tipo' => 'encuentro',
                'resumen' => 'Muy pronto anunciaremos la fecha, la localidad y el tema del próximo encuentro con las familias.',
                'cuerpo' => '<p>Los encuentros comunitarios son un espacio para escuchar a las familias de cada localidad, conocer sus propuestas y dar seguimiento a lo que nos plantean.</p><p>Aquí publicaremos la fecha, el lugar y el tema del próximo encuentro.</p>',
            ],
            [
                'slug' => 'jornada-informativa',
                'titulo' => 'Jornada informativa',
                'tipo' => 'jornada',
                'resumen' => 'Información y orientación sobre programas y servicios: requisitos oficiales y la instancia que corresponde.',
                'cuerpo' => '<p>En las jornadas informativas compartimos los requisitos oficiales de programas y servicios, y orientamos sobre la instancia que tiene las facultades para atender cada caso.</p>',
            ],
            [
                'slug' => 'seguimiento-de-gestiones',
                'titulo' => 'Seguimiento de gestiones',
                'tipo' => 'gestion',
                'resumen' => 'Un resumen de las solicitudes recibidas y del seguimiento que les damos.',
                'cuerpo' => '<p>Cada solicitud que llega a La Casa del Pueblo recibe seguimiento. En esta sección compartiremos un resumen de lo atendido.</p>',
            ],
        ];

        $creadas = [];

        foreach ($noticias as $i => $datos) {
            $creadas[$datos['slug']] = Publicacion::firstOrCreate(
                ['slug' => $datos['slug']],
                [
                    ...$datos,
                    'estado' => Publicacion::ESTADO_PUBLICADA,
                    // Escalonadas, para que salgan en el orden del boceto.
                    'publicada_en' => now()->subMinutes(10 - $i),
                ],
            );
        }

        if (Diapositiva::query()->exists()) {
            $this->command?->info('El carrusel ya tiene imágenes: no se añaden las de muestra.');

            return;
        }

        $diapositivas = [
            [
                'titulo' => 'Aquí tu voz cuenta',
                'descripcion' => "Imagen de ejemplo. Sustitúyela por una foto de La Casa del Pueblo en el panel → Carrusel.\n\nEl botón de abajo lleva a una sección de esta misma página.",
                'imagen' => 'carrusel/muestra-1.svg',
                'destino_tipo' => Diapositiva::DESTINO_SECCION,
                'destino_valor' => 'atencion-ciudadana',
                'destino_rotulo' => '¿Cómo podemos orientarte?',
            ],
            [
                'titulo' => 'Encuentros en nuestras comunidades',
                'descripcion' => "Imagen de ejemplo. El botón de abajo lleva a una noticia o actividad.",
                'imagen' => 'carrusel/muestra-2.svg',
                'destino_tipo' => Diapositiva::DESTINO_NOTICIA,
                'destino_valor' => (string) ($creadas['proximo-encuentro-comunitario']->id ?? ''),
                'destino_rotulo' => null,
            ],
            [
                'titulo' => 'Paso de Ovejas se construye entre todas y todos',
                'descripcion' => 'Imagen de ejemplo, sin botón.',
                'imagen' => 'carrusel/muestra-3.svg',
                'destino_tipo' => Diapositiva::DESTINO_NINGUNO,
                'destino_valor' => null,
                'destino_rotulo' => null,
            ],
        ];

        // Los dibujos, al disco público (la tabla `archivos`), si no están ya.
        $disco = Storage::disk('public');

        foreach ($diapositivas as $datos) {
            $origen = database_path('muestras/'.$datos['imagen']);

            if (is_file($origen) && ! $disco->exists($datos['imagen'])) {
                $disco->put($datos['imagen'], (string) file_get_contents($origen), ['mimetype' => 'image/svg+xml']);
            }
        }

        foreach ($diapositivas as $i => $datos) {
            Diapositiva::create([...$datos, 'activa' => true, 'orden' => $i + 1]);
        }

        $this->command?->info('Contenido de muestra listo: 3 noticias y 3 imágenes del carrusel.');
    }
}
