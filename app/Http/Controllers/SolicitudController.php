<?php

namespace App\Http\Controllers;

use App\Http\Requests\SolicitudRequest;
use App\Mail\AvisoDeSolicitud;
use App\Models\Solicitud;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

/**
 * Recibe el formulario «Queremos escucharte» (portada, #escuchanos).
 *
 * Es el único sitio del proyecto que escribe datos personales de terceros, y
 * hace cuatro cosas: valida (SolicitudRequest), GUARDA con la marca de
 * consentimiento, avisa por correo si hay buzón configurado, y responde.
 *
 * DESPUÉS, EN EL NAVEGADOR, se abre WhatsApp con el mensaje armado, como hacía
 * el boceto: la respuesta trae la dirección `wa.me` lista (vacía si todavía no
 * hay número en «Datos de la Casa»). Ver modules/casadelpueblo/public/js.
 */
class SolicitudController extends Controller
{
    public function guardar(SolicitudRequest $peticion): RedirectResponse|JsonResponse
    {
        $datos = $peticion->safe()->only(['nombre', 'localidad', 'telefono', 'tema', 'descripcion']);

        $solicitud = Solicitud::create([
            ...array_map(static fn ($valor): string => trim((string) $valor), $datos),
            // La prueba de que se consintió, y sobre qué texto del aviso.
            'consentimiento_en' => now(),
            'aviso_version' => (string) config('sitio.solicitudes.aviso_version'),
        ]);

        $this->avisa($solicitud);

        $whatsapp = microsite_whatsapp();
        $enlace = $whatsapp === ''
            ? ''
            : preg_replace('/\?.*$/', '', $whatsapp).'?text='.rawurlencode($solicitud->mensajeDeWhatsapp());

        $mensaje = $enlace === ''
            ? 'Recibimos tu solicitud. Pronto nos pondremos en contacto contigo.'
            : 'Recibimos tu solicitud. Se abrirá WhatsApp con tu mensaje listo para enviar.';

        // El envío sin recargar espera JSON; el envío normal (sin JavaScript),
        // una redirección. Las dos vías guardan lo mismo.
        if ($peticion->expectsJson()) {
            return response()->json(['mensaje' => $mensaje, 'whatsapp' => $enlace]);
        }

        return back()
            ->with('solicitud.exito', $mensaje)
            ->with('solicitud.whatsapp', $enlace)
            ->withFragment('escuchanos');
    }

    /**
     * Manda el aviso al correo de la Casa y NUNCA rompe el envío del visitante.
     *
     * PRIMERO SE GUARDA Y LUEGO SE AVISA: si el correo falla, la solicitud ya
     * está en la base (panel → Solicitudes) y el fallo queda en el registro
     * con su id. Sin SITIO_CORREO_AVISOS en el .env no se intenta siquiera.
     */
    private function avisa(Solicitud $solicitud): void
    {
        $destino = trim((string) config('sitio.correo_avisos'));

        if ($destino === '') {
            return;
        }

        try {
            Mail::to($destino)->send(new AvisoDeSolicitud($solicitud));
        } catch (Throwable $fallo) {
            Log::error('No se pudo enviar el aviso de una solicitud.', [
                'solicitud' => $solicitud->id,
                'motivo' => $fallo->getMessage(),
            ]);
        }
    }

    /** El aviso de privacidad, enlazado desde la casilla del formulario. */
    public function aviso(): View
    {
        return view('sitio::aviso-de-privacidad', [
            'meses' => (int) config('sitio.solicitudes.meses_de_conservacion'),
            'version' => (string) config('sitio.solicitudes.aviso_version'),
        ]);
    }
}
