<?php

namespace App\Observers\Pedidos;

/**
 * Patrón Observer - rol SUBJECT.
 */
interface PedidoSubject
{
    public function attach(PedidoObserver $observer): void;

    public function detach(PedidoObserver $observer): void;

    public function notify(PedidoConfirmado $evento): void;
}
