<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Correo con el enlace de un solo uso para que la propietaria elija una contraseña nueva (SCRUM-39). */
class EnlaceRecuperacion extends Mailable
{
    use Queueable;

    public function __construct(public string $nombre, public string $enlace, public int $minutos)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Elige una nueva contraseña · Pollos RR&J');
    }

    public function content(): Content
    {
        return new Content(view: 'correos.recuperacion');
    }
}
