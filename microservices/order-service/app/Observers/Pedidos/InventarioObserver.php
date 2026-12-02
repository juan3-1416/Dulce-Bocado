<?php

namespace App\Observers\Pedidos;

use App\Models\PedidoReaccion;

/**
 * Patrón Observer - CONCRETE OBSERVER: registra qué debe preparar el almacén.
 *
 * No descuenta stock: esa operación es crítica y debe validarse
 * en inventory-service, no en una reacción posterior a la confirmación.
 */
class InventarioObserver implements PedidoObserver
{
    public function __construct(
        private readonly RegistroReacciones $registro,
    ) {
    }

    public function update(PedidoConfirmado $evento): void
    {
        $this->registro->ejecutarUnaVez(
            $evento,
            'InventarioObserver',
            function () use ($evento): array {
                $productos = array_map(
                    fn (array $p): string =>
                        "{$p['cantidad']} x {$p['producto']} ({$p['presentacion']})",
                    $evento->productos
                );

                return [
                    'estado' => PedidoReaccion::COMPLETADA,
                    'mensaje' => 'Tarea para almacén: preparar '
                        .implode(', ', $productos).'.',
                ];
            }
        );
    }
}
