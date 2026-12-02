<?php

namespace App\Observers\Pedidos;

use Throwable;

/**
 * Patrón Observer - rol CONCRETE SUBJECT.
 *
 * Administra las suscripciones y comunica el evento. El estado se
 * conserva en el modelo Pedido; la lista de observadores vive aquí
 * porque Eloquent crea una instancia nueva cada vez que lee un pedido.
 */
class PedidoNotificador implements PedidoSubject
{
    /** @var array<int, PedidoObserver> */
    private array $observers = [];

    public function attach(PedidoObserver $observer): void
    {
        // La clave por objeto evita suscribir dos veces la misma instancia.
        $this->observers[spl_object_id($observer)] = $observer;
    }

    public function detach(PedidoObserver $observer): void
    {
        unset($this->observers[spl_object_id($observer)]);
    }

    public function notify(PedidoConfirmado $evento): void
    {
        foreach ($this->observers as $observer) {
            try {
                $observer->update($evento);
            } catch (Throwable $e) {
                // El fallo de un observador no detiene a los demás
                // ni revierte el pedido, que ya está confirmado.
                report($e);
            }
        }
    }
}
