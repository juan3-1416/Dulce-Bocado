<?php

namespace App\Mail;

use App\Observers\Pedidos\PedidoConfirmado;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class PedidoConfirmadoMail extends Mailable
{
    public function __construct(
        public readonly PedidoConfirmado $evento,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Dulce Bocado: tu pedido #{$this->evento->pedidoId} fue confirmado",
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.pedido-confirmado');
    }
}
