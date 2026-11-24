<?php

namespace Tests\Feature;

use App\Models\Diapositiva;
use App\Models\Publicacion;
use App\Models\Solicitud;
use App\Models\User;
use Database\Seeders\SitioSeeder;
use Database\Seeders\TipoPublicacionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * La primera etapa: la portada del boceto, el carrusel, el formulario al
 * final y los dos roles del panel.
 */
class SitioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([SitioSeeder::class, TipoPublicacionSeeder::class]);
    }

    public function test_la_portada_se_ve_entera_con_los_textos_del_boceto(): void
    {
        $respuesta = $this->get('/')->assertOk();

        $respuesta->assertSee('Aquí tu voz cuenta.', false);
        $respuesta->assertSee('Un espacio abierto para nuestra gente.', false);
        $respuesta->assertSee('¿Cómo podemos orientarte?', false);
        $respuesta->assertSee('Paso de Ovejas se construye entre todas y todos.', false);
        $respuesta->assertSee('Estamos cerca de ti.', false);
        $respuesta->assertSee('Queremos escucharte.', false);
        $respuesta->assertSee('Puente Jula');

        // Nunca un corchete del boceto en la página.
        $respuesta->assertDontSee('[Fecha', false);
        $respuesta->assertDontSee('[Número]', false);
        $respuesta->assertSee('Por confirmar');
    }

    public function test_el_formulario_va_al_final_despues_de_contacto(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $contacto = strpos($html, 'id="contacto"');
        $formulario = strpos($html, 'id="escuchanos"');

        $this->assertNotFalse($contacto);
        $this->assertNotFalse($formulario);
        $this->assertGreaterThan($contacto, $formulario);
    }

    public function test_el_carrusel_sale_entre_la_portada_y_quienes_somos_solo_con_imagenes(): void
    {
        $this->get('/')->assertOk()->assertDontSee('data-carrusel', false);

        Diapositiva::create([
            'titulo' => 'Una imagen de prueba',
            'descripcion' => 'La descripción que sale al abrirla.',
            'imagen' => 'carrusel/prueba.jpg',
            'destino_tipo' => Diapositiva::DESTINO_SECCION,
            'destino_valor' => 'contacto',
        ]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('Una imagen de prueba', $html);
        $this->assertStringContainsString('data-abrir-destino="#contacto"', $html);
        $this->assertGreaterThan(strpos($html, 'id="inicio"'), strpos($html, 'data-carrusel'));
        $this->assertLessThan(strpos($html, 'id="quienes-somos"'), strpos($html, 'data-carrusel'));
    }

    public function test_una_diapositiva_inactiva_o_con_noticia_en_borrador_no_lleva_boton(): void
    {
        $borrador = Publicacion::create([
            'titulo' => 'En borrador', 'slug' => 'en-borrador', 'resumen' => 'x',
            'estado' => Publicacion::ESTADO_BORRADOR,
        ]);

        $diapositiva = Diapositiva::create([
            'titulo' => 'Con noticia', 'imagen' => 'carrusel/a.jpg',
            'destino_tipo' => Diapositiva::DESTINO_NOTICIA, 'destino_valor' => (string) $borrador->id,
        ]);

        $this->assertSame('', $diapositiva->urlDeDestino());

        $diapositiva->update(['destino_tipo' => Diapositiva::DESTINO_URL, 'destino_valor' => 'javascript:alert(1)']);
        $this->assertSame('', $diapositiva->fresh()->urlDeDestino());
    }

    public function test_la_solicitud_se_guarda_con_su_consentimiento(): void
    {
        $this->postJson('/solicitud', [
            'nombre' => 'Persona de Prueba',
            'localidad' => 'Tolome',
            'telefono' => '279 123 4567',
            'tema' => 'Campo y comunidades',
            'descripcion' => 'Necesito orientación.',
            'aviso' => '1',
        ])->assertOk()->assertJsonStructure(['mensaje', 'whatsapp']);

        $solicitud = Solicitud::first();

        $this->assertNotNull($solicitud);
        $this->assertSame('Tolome', $solicitud->localidad);
        $this->assertNotNull($solicitud->consentimiento_en);
        $this->assertNull($solicitud->atendida_en);
    }

    public function test_sin_autorizacion_o_con_la_trampa_llena_no_se_guarda(): void
    {
        $datos = [
            'nombre' => 'X', 'localidad' => 'Y', 'telefono' => '2791234567',
            'tema' => 'Otro', 'descripcion' => 'Z',
        ];

        $this->postJson('/solicitud', $datos)->assertStatus(422)->assertJsonValidationErrors('aviso');
        $this->postJson('/solicitud', [...$datos, 'aviso' => '1', 'sitio_web' => 'spam'])->assertStatus(422);
        $this->postJson('/solicitud', [...$datos, 'aviso' => '1', 'tema' => 'Inventado'])->assertStatus(422);

        $this->assertSame(0, Solicitud::count());
    }

    public function test_las_noticias_tienen_listado_y_ficha(): void
    {
        Publicacion::create([
            'titulo' => 'Encuentro en Tolome', 'slug' => 'encuentro-en-tolome',
            'resumen' => 'Un resumen.', 'tipo' => 'encuentro',
            'estado' => Publicacion::ESTADO_PUBLICADA, 'publicada_en' => now()->subMinute(),
            'fecha_actividad' => now()->addWeek(), 'lugar' => 'Tolome',
        ]);

        $this->get('/')->assertSee('Encuentro en Tolome');
        $this->get('/noticias')->assertOk()->assertSee('Encuentro en Tolome');
        $this->get('/noticias/encuentro-en-tolome')->assertOk()->assertSee('Dónde:', false);
        $this->get('/noticias/no-existe')->assertNotFound();
    }

    /*
     * Una cuenta por prueba: el panel usa AuthenticateSession, que guarda en
     * la sesión la huella de la contraseña de la primera cuenta. Si la misma
     * prueba cambia a otra cuenta, la huella no cuadra y la saca al login (302).
     */
    public function test_el_admin_llena_datos_y_no_entra_al_contenido_del_sitio(): void
    {
        $admin = User::where('rol', User::ROL_ADMIN)->firstOrFail();

        $this->actingAs($admin)->get('/admin/datos')->assertOk();
        $this->actingAs($admin)->get('/admin/contenido')->assertForbidden();
        $this->actingAs($admin)->get('/admin/usuarios')->assertForbidden();
    }

    public function test_el_superadmin_entra_al_contenido_a_los_datos_y_a_las_cuentas(): void
    {
        $superadmin = User::where('rol', User::ROL_SUPERADMIN)->firstOrFail();

        $this->actingAs($superadmin)->get('/admin/contenido')->assertOk();
        $this->actingAs($superadmin)->get('/admin/datos')->assertOk();
        $this->actingAs($superadmin)->get('/admin/usuarios')->assertOk();
    }
}
