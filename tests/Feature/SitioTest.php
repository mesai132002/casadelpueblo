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
 * El sitio con el diseño nuevo (el elegido en el laboratorio): la portada, el
 * carrusel, el formulario en tres pasos al final, las noticias, el aviso de
 * obra y los dos roles del panel.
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

        // El titular va partido (su última palabra lleva el subrayado dorado).
        $respuesta->assertSeeText('Aquí tu voz cuenta.');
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
        $this->get('/')->assertOk()->assertDontSee('data-cp-historias', false);

        Diapositiva::create([
            'titulo' => 'Una imagen de prueba',
            'descripcion' => 'La descripción que sale al abrirla.',
            'imagen' => 'carrusel/prueba.jpg',
            'destino_tipo' => Diapositiva::DESTINO_SECCION,
            'destino_valor' => 'contacto',
        ]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('Una imagen de prueba', $html);
        $this->assertStringContainsString('data-visor-destino="#contacto"', $html);
        $this->assertGreaterThan(strpos($html, 'id="inicio"'), strpos($html, 'data-cp-historias'));
        $this->assertLessThan(strpos($html, 'id="quienes-somos"'), strpos($html, 'data-cp-historias'));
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
        $this->get('/noticias/encuentro-en-tolome')->assertOk()
            ->assertSee('Dónde', false)
            ->assertSee('Compartir por WhatsApp', false)
            // Comparte el enlace de esta ficha.
            ->assertSee(rawurlencode(route('noticias.show', 'encuentro-en-tolome')), false);
        $this->get('/noticias/no-existe')->assertNotFound();
    }

    public function test_la_portada_trae_el_diseno_nuevo(): void
    {
        $respuesta = $this->get('/')->assertOk();

        // Su hoja, sus letras (Plaza) y nada del laboratorio.
        $respuesta->assertSee('css/casadelpueblo.css', false);
        $respuesta->assertSee('family=Alegreya', false);
        $respuesta->assertDontSee('family=Fraunces', false);
        // «Contáctanos» con su conversación, el menú, el formulario en pasos
        // que SÍ envía, y los avisos de «falta» que son los del servidor.
        $respuesta->assertSee('data-cp-contactanos', false);
        $respuesta->assertSee(' popover ', false);
        $respuesta->assertSee('data-cp-menu-hoja', false);
        $respuesta->assertSee('data-cp-pasos', false);
        $respuesta->assertSee('action="'.route('solicitud.guardar').'"', false);
        $respuesta->assertSee('Escribe tu nombre completo.', false);
        // Cada tema es un botón con el valor exacto que valida el servidor.
        $respuesta->assertSee('value="Campo y comunidades"', false);
        // Sin WhatsApp en Datos de la Casa, sin «¿Prefieres hablar?».
        $respuesta->assertDontSee('¿Prefieres hablar?', false);
    }

    public function test_hoy_sale_con_las_actividades_de_hoy(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('Hoy no hay actividades programadas.', false)
            ->assertDontSee('data-cp-hoy-item', false);

        Publicacion::create([
            'titulo' => 'Jornada de hoy', 'slug' => 'jornada-de-hoy',
            'resumen' => 'x', 'tipo' => 'encuentro',
            'estado' => Publicacion::ESTADO_PUBLICADA, 'publicada_en' => now()->subWeek(),
            'fecha_actividad' => now()->startOfDay()->addHours(12), 'lugar' => 'Tolome',
        ]);

        $this->get('/')->assertOk()->assertSee('data-cp-hoy-item', false)->assertSee('Jornada de hoy');
        $this->get('/noticias')->assertOk()->assertSee('cp-hoy--siempre', false)->assertSee('data-cp-hoy-item', false);
    }

    public function test_el_aviso_de_obra_no_ensena_menu_ni_enlaces(): void
    {
        $this->view('sitio::construccion')
            ->assertSee('Estamos preparando nuestro sitio.', false)
            ->assertDontSee('cp-barra__menu', false)
            ->assertDontSee('data-cp-menu-hoja', false)
            ->assertDontSee('id="secciones"', false)
            ->assertDontSee(route('aviso-de-privacidad'), false);
    }

    public function test_los_textos_nuevos_del_diseno_se_editan_en_el_panel(): void
    {
        $campos = collect(\CasaDelPueblo\Sitio\Cms\ContentSchema::fields())
            ->reject(fn (array $campo): bool => str_ends_with($campo['key'], '.alinear'));

        foreach ([
            'inicio.hero.titulo', 'inicio.hero.palabras', 'inicio.hero.boton_contacto',
            'inicio.charla.pregunta', 'general.menu.boton', 'general.pie.arriba',
            'inicio.noticias.hoy', 'inicio.formulario.siguiente', 'inicio.formulario.paso_de',
            'noticias.ficha.compartir', 'noticias.ficha.como_llegar',
        ] as $clave) {
            $this->assertTrue($campos->contains('key', $clave), "Falta en el panel: {$clave}");
        }

        // Ninguna clave declarada dos veces con valores de fábrica distintos.
        $campos->groupBy('key')->each(function ($mismos, string $clave): void {
            $this->assertCount(1, $mismos->pluck('default')->unique(), "Valores de fábrica distintos: {$clave}");
        });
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

    public function test_apariencia_solo_para_el_superadmin_y_con_su_muestra(): void
    {
        $admin = User::where('rol', User::ROL_ADMIN)->firstOrFail();
        $this->actingAs($admin)->get('/admin/apariencia')->assertForbidden();
    }

    public function test_el_superadmin_ve_apariencia_con_la_muestra(): void
    {
        $superadmin = User::where('rol', User::ROL_SUPERADMIN)->firstOrFail();
        $this->actingAs($superadmin)->get('/admin/apariencia')->assertOk()
            ->assertSee('Así se verá el sitio con estos colores', false)
            ->assertSee('Contraste de cada par', false);
    }

    public function test_la_paleta_guardada_pinta_el_sitio_y_la_de_fabrica_no_emite_nada(): void
    {
        $this->get('/')->assertOk()->assertDontSee('--guinda-relleno:', false);

        $sitio = \App\Models\Sitio::actual();
        $sitio->ajustes = ['paleta' => ['guinda' => '#0D47A1']];
        $sitio->save();
        \App\Models\Sitio::olvidar();

        $this->get('/')->assertOk()->assertSee('--guinda:#0D47A1', false)->assertSee('--oro:#D8B56D', false);
        $this->assertSame([], \CasaDelPueblo\Sitio\Cms\Paleta::avisosDeContraste(\CasaDelPueblo\Sitio\Cms\Paleta::deSitio(null)));
    }

    public function test_las_imagenes_viven_en_la_base_y_se_sirven_por_media(): void
    {
        $disco = \Illuminate\Support\Facades\Storage::disk('public');
        $disco->put('carrusel/prueba.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>', ['mimetype' => 'image/svg+xml']);

        // En la tabla, no en una carpeta; y la dirección termina en /media/….
        $this->assertSame(1, \Illuminate\Support\Facades\DB::table('archivos')->where('ruta', 'carrusel/prueba.svg')->count());
        $this->assertStringEndsWith('/media/carrusel/prueba.svg', $disco->url('carrusel/prueba.svg'));
        $this->assertTrue($disco->exists('carrusel/prueba.svg'));
        $this->assertSame(['carrusel/prueba.svg'], $disco->allFiles());

        $respuesta = $this->get('/media/carrusel/prueba.svg')->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
        $this->assertStringContainsString('<svg', (string) $respuesta->getContent());

        // Lo que el navegador ya tiene no se vuelve a mandar.
        $this->get('/media/carrusel/prueba.svg', ['If-None-Match' => (string) $respuesta->headers->get('ETag')])->assertStatus(304);
        $this->get('/media/no-existe.jpg')->assertNotFound();

        $disco->deleteDirectory('carrusel');
        $this->assertFalse($disco->exists('carrusel/prueba.svg'));
    }

    public function test_una_direccion_vieja_de_noticia_lleva_a_la_nueva_en_postgresql(): void
    {
        // Como en el panel: se publica con una dirección y luego se cambia.
        // `slugs_anteriores` no es «fillable»: lo llena el modelo al guardar.
        $noticia = Publicacion::create([
            'titulo' => 'Encuentro', 'slug' => 'encuentro-viejo', 'resumen' => 'x', 'tipo' => 'encuentro',
            'estado' => Publicacion::ESTADO_PUBLICADA, 'publicada_en' => now()->subMinute(),
        ]);
        $noticia->update(['titulo' => 'Encuentro renombrado', 'slug' => 'encuentro-renombrado']);
        $this->assertSame(['encuentro-viejo'], $noticia->fresh()->slugs_anteriores);

        // La lista de direcciones viejas es json: en PostgreSQL se busca su texto.
        $this->get('/noticias/encuentro-viejo')->assertRedirect(route('noticias.show', 'encuentro-renombrado'));
    }
}
