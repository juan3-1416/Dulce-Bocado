<?php

namespace App\Observers\Pedidos;

use App\Models\DetallePedido;
use App\Models\Pedido;

/**
 * Evento inmutable que reciben los observadores (enfoque push).
 *
 * En Dulce Bocado un pedido se confirma cuando pasa de
 * PROGRAMADO a EN_PROCESO ("Iniciar preparación").
 */
final readonly class PedidoConfirmado
{
    /**
     * @param list<array{producto: string, presentacion: string, cantidad: int}> $productos
     */
    public function __construct(
        public string $eventoId,
        public int $pedidoId,
        public ?int $clienteId,
        public string $nombreCliente,
        public string $total,
        public string $moneda,
        public string $fechaEntrega,
        public string $horaEntrega,
        public array $productos,
        public int $actorId,
    ) {
    }

    public static function desdePedido(Pedido $pedido, int $actorId): self
    {
        return new self(
            // Es el mismo ID en cada reintento: permite detectar duplicados.
            eventoId: 'PEDIDO_CONFIRMADO:'.$pedido->id_pedido,
            pedidoId: (int) $pedido->id_pedido,
            clienteId: $pedido->id_cliente !== null
                ? (int) $pedido->id_cliente
                : null,
            nombreCliente: $pedido->nombre_cliente_snapshot
                ?? $pedido->nombre_cliente_ocasional
                ?? 'Cliente',
            total: (string) $pedido->total,
            moneda: (string) $pedido->moneda,
            fechaEntrega: $pedido->fecha_entrega->format('d/m/Y'),
            horaEntrega: substr((string) $pedido->hora_entrega, 0, 5),
            productos: $pedido->detalles
                ->map(fn (DetallePedido $detalle): array => [
                    'producto' => $detalle->nombre_producto_snapshot,
                    'presentacion' => $detalle->nombre_presentacion_snapshot,
                    'cantidad' => $detalle->cantidad,
                ])
                ->values()
                ->all(),
            actorId: $actorId,
        );
    }
}
