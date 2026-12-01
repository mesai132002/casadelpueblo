<?php

namespace Tests\Feature;

use App\Models\Publicacion;
use App\Models\User;
use Database\Seeders\SitioSeeder;
use Database\Seeders\TipoPublicacionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * El laboratorio de diseño (/experimentar-diseno): solo con sesión del panel,
 * y sin tocar el sitio (ni su hoja, ni sus campos editables, ni el formulario).
 */
class LaboratorioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([SitioSeeder::class, TipoPublicacionSeeder::class]);
    }

    public function test_sin_sesion_lleva_al_login_del_panel(): void
    {
        $this->get('/experimentar-diseno')->assertRedirect('/admin/login');
    }

    public function test_con_sesion_se_ve_con_los_textos_de_verdad_y_sin_indexar(): void
    {
        // La cuenta de arranque del admin (SitioSeeder): también la ve.
        $usuario = User::where('rol', User::ROL_ADMIN)->firstOrFail();

        $respuesta = $this->actingAs($usuario)->get('/experimentar-diseno')->assertOk();

        $respuesta->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $respuesta->assertSee('noindex, nofollow', false);
        // Los textos de la portada, leídos por su clave.
        $respuesta->assertSee('Un espacio abierto para nuestra gente.', false);
        $respuesta->assertSee('¿Cómo podemos orientarte?', false);
        $respuesta->assertSee('Puente Jula');
        // Su hoja y su guion; NUNCA la del sitio, ni el envío de solicitudes.
        $respuesta->assertSee('css/laboratorio.css', false);
        $respuesta->assertSee('js/laboratorio.js', false);
        $respuesta->assertDontSee('css/casadelpueblo.css', false);
        $respuesta->assertDontSee(route('solicitud.guardar'), false);
    }

    public function test_la_muestra_pide_sesion_y_trae_lo_elegido(): void
    {
        $this->get('/experimentar-diseno/muestra')->assertRedirect('/admin/login');

        $usuario = User::where('rol', User::ROL_SUPERADMIN)->firstOrFail();

        $respuesta = $this->actingAs($usuario)->get('/experimentar-diseno/muestra')->assertOk();

        $respuesta->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        // Portada con un solo botón que abre el chat; Noticias con «Hoy»;
        // «¿Prefieres hablar?» junto al formulario; el visor del carrusel.
        $respuesta->assertSee('data-cp-contactanos', false);
        $respuesta->assertSee(' popover ', false);
        $respuesta->assertSee('data-cp-hoy', false);
        $respuesta->assertSee('¿Prefieres hablar?', false);
        $respuesta->assertSee('data-cp-visor', false);
        // Solo las letras elegidas, y nada del sitio ni del envío.
        $respuesta->assertDontSee('family=Archivo', false);
        $respuesta->assertDontSee('css/casadelpueblo.css', false);
        $respuesta->assertDontSee(route('solicitud.guardar'), false);

        // El «Hoy» simulado no rompe nada.
        $this->actingAs($usuario)->get('/experimentar-diseno/muestra?ver-hoy=1')->assertOk();
    }

    public function test_la_muestra_de_noticias_tiene_listado_y_ficha_y_enlaza_entre_muestras(): void
    {
        Publicacion::create([
            'titulo' => 'Encuentro en Tolome', 'slug' => 'encuentro-en-tolome',
            'resumen' => 'Un resumen.', 'tipo' => 'encuentro',
            'estado' => Publicacion::ESTADO_PUBLICADA, 'publicada_en' => now()->subMinute(),
            'fecha_actividad' => now()->addWeek(), 'lugar' => 'Tolome',
        ]);

        $this->get('/experimentar-diseno/muestra/noticias')->assertRedirect('/admin/login');

        $usuario = User::where('rol', User::ROL_SUPERADMIN)->firstOrFail();

        // El listado: la noticia, enlazada a SU ficha de muestra (no a /noticias).
        $this->actingAs($usuario)->get('/experimentar-diseno/muestra/noticias')->assertOk()
            ->assertSee('Encuentro en Tolome')
            ->assertSee('/experimentar-diseno/muestra/noticias/encuentro-en-tolome', false)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        // La ficha: con «Compartir por WhatsApp» hacia la ficha DE VERDAD.
        $this->actingAs($usuario)->get('/experimentar-diseno/muestra/noticias/encuentro-en-tolome')->assertOk()
            ->assertSee('Encuentro en Tolome')
            ->assertSee('wa.me', false)
            ->assertSee(rawurlencode(route('noticias.show', 'encuentro-en-tolome')), false);

        // Una que no existe: 404.
        $this->actingAs($usuario)->get('/experimentar-diseno/muestra/noticias/no-existe')->assertNotFound();

        // La portada de muestra enlaza a las noticias de muestra.
        $this->actingAs($usuario)->get('/experimentar-diseno/muestra')->assertOk()
            ->assertSee('/experimentar-diseno/muestra/noticias', false);
    }

    public function test_el_sitio_no_carga_nada_del_laboratorio(): void
    {
        $this->get('/')->assertOk()
            ->assertDontSee('laboratorio.css', false)
            ->assertDontSee('laboratorio.js', false)
            ->assertDontSee('experimentar-diseno', false);
    }

    public function test_el_laboratorio_no_declara_campos_editables(): void
    {
        $vistas = array_merge(
            [
                base_path('modules/casadelpueblo/resources/views/laboratorio.blade.php'),
                base_path('modules/casadelpueblo/resources/views/laboratorio-muestra.blade.php'),
                base_path('modules/casadelpueblo/resources/views/laboratorio-muestra-base.blade.php'),
                base_path('modules/casadelpueblo/resources/views/laboratorio-muestra-noticias.blade.php'),
                base_path('modules/casadelpueblo/resources/views/laboratorio-muestra-noticia.blade.php'),
            ],
            File::glob(base_path('modules/casadelpueblo/resources/views/laboratorio/*.blade.php')),
        );

        $this->assertNotEmpty($vistas);

        foreach ($vistas as $vista) {
            $this->assertDoesNotMatchRegularExpression(
                '/@ms(Text|Html|Plain|Media|Link)\s*\(/',
                (string) file_get_contents($vista),
                basename($vista).' declara un campo editable: el laboratorio solo LEE los de la portada.',
            );
        }
    }
}
