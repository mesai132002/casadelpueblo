<?php

namespace App\Mail;

use App\Models\Solicitud;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * El aviso por correo de una solicitud nueva.
 *
 * LISTO PARA CUANDO HAYA BUZÓN: hoy no sale nada porque SITIO_CORREO_AVISOS
 * está vacío (ver SolicitudController::avisa). Para encenderlo basta llenar
 * esa línea y las MAIL_* del .env del servidor; no hay que tocar código.
 *
 * Va SIN cola a propósito: el servidor no tiene un proceso que la atienda.
 */
class AvisoDeSolicitud extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Solicitud $solicitud) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Nueva solicitud: '.$this->solicitud->tema.' · '.$this->solicitud->localidad,
        );
    }

    public function content(): Content
    {
        return new Content(text: 'correo.solicitud');
    }
}
