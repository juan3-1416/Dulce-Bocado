<?php

namespace App\Console\Commands;

use App\Models\Pedido;
use App\Models\PedidoReaccion;
use App\Observers\Pedidos\PedidoConfirmado;
use App\Observers\Pedidos\PedidoSubject;
use Illuminate\Console\Command;

class ReintentarReaccionesPedido extends Command
{
    protected $signature = 'pedidos:reintentar-reacciones
        {pedido : ID del pedido}
        {--actor= : ID del usuario que solicita el reintento}';

    protected $description = 'Reenvía el evento de un pedido EN_PROCESO sin volver a confirmarlo';

    public function handle(PedidoSubject $notificador): int
    {
        $pedido = Pedido::query()
            ->with('detalles')
            ->find((int) $this->argument('pedido'));

        if (!$pedido || $pedido->estado !== 'EN_PROCESO') {
            $this->error('El pedido no existe o no está EN_PROCESO.');

            return self::FAILURE;
        }

        $actorId = (int) ($this->option('actor') ?: $pedido->id_usuario);

        $notificador->notify(
            PedidoConfirmado::desdePedido($pedido, $actorId)
        );

        $reacciones = PedidoReaccion::query()
            ->where('id_pedido', $pedido->id_pedido)
            ->orderBy('id_pedido_reaccion')
            ->get(['observador', 'estado', 'intentos']);

        $this->table(
            ['Observador', 'Estado', 'Intentos'],
            $reacciones->toArray()
        );

        return $reacciones->contains('estado', PedidoReaccion::FALLIDA)
            ? self::FAILURE
            : self::SUCCESS;
    }
}
