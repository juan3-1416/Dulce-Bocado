<?php

namespace App\Observers\Pedidos;

use App\Mail\PedidoConfirmadoMail;
use App\Models\PedidoReaccion;
use App\Services\Clientes\ClienteService;
use Illuminate\Support\Facades\Mail;

/**
 * Patrón Observer - CONCRETE OBSERVER: envía la confirmación al cliente.
 */
class CorreoObserver implements PedidoObserver
{
    public function __construct(
        private readonly RegistroReacciones $registro,
        private readonly ClienteService $clientes,
    ) {
    }

    public function update(PedidoConfirmado $evento): void
    {
        $this->registro->ejecutarUnaVez(
            $evento,
            'CorreoObserver',
            function () use ($evento): array {
                $correo = $evento->clienteId !== null
                    ? $this->clientes->obtenerCorreo(
                        $evento->clienteId,
                        $evento->actorId
                    )
                    : null;

                if ($correo === null) {
                    return [
                        'estado' => PedidoReaccion::OMITIDA,
                        'mensaje' => 'El cliente no tiene un correo registrado.',
                    ];
                }

                Mail::to($correo)->send(new PedidoConfirmadoMail($evento));

                return [
                    'estado' => PedidoReaccion::COMPLETADA,
                    'mensaje' => 'Correo de confirmación enviado al cliente.',
                ];
            }
        );
    }
}
