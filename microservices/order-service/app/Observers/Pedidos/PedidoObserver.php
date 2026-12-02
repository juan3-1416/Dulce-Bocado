<?php

namespace App\Observers\Pedidos;

/**
 * Patrón Observer - rol OBSERVER.
 *
 * Contrato común: el sujeto solo conoce este método,
 * nunca las clases concretas que reaccionan.
 */
interface PedidoObserver
{
    public function update(PedidoConfirmado $evento): void;
}
