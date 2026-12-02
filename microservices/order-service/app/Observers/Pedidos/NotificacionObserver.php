<?php

namespace App\Observers\Pedidos;

use App\Models\PedidoReaccion;

/**
 * Patrón Observer - CONCRETE OBSERVER: registra un aviso interno
 * visible para los usuarios autorizados a gestionar pedidos.
 */
class NotificacionObserver implements PedidoObserver
{
    public function __construct(
        private readonly RegistroReacciones $registro,
    ) {
    }

    public function update(PedidoConfirmado $evento): void
    {
        $this->registro->ejecutarUnaVez(
            $evento,
            'NotificacionObserver',
            fn (): array => [
                'estado' => PedidoReaccion::COMPLETADA,
                'mensaje' => "Pedido #{$evento->pedidoId} de {$evento->nombreCliente} "
                    ."confirmado. Entrega: {$evento->fechaEntrega} a las {$evento->horaEntrega}.",
            ]
        );
    }
}
