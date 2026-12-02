<?php

namespace Tests\Unit;

use App\Observers\Pedidos\PedidoConfirmado;
use App\Observers\Pedidos\PedidoNotificador;
use App\Observers\Pedidos\PedidoObserver;
use RuntimeException;
use Tests\TestCase;

/**
 * Prueba el mecanismo del patrón sin base de datos ni servicios externos.
 */
class PedidoNotificadorTest extends TestCase
{
    private function evento(): PedidoConfirmado
    {
        return new PedidoConfirmado(
            eventoId: 'PEDIDO_CONFIRMADO:1',
            pedidoId: 1,
            clienteId: null,
            nombreCliente: 'Ana',
            total: '20.50',
            moneda: 'BOB',
            fechaEntrega: '05/12/2026',
            horaEntrega: '12:00',
            productos: [],
            actorId: 17,
        );
    }

    private function espia(): PedidoObserver
    {
        return new class implements PedidoObserver {
            /** @var list<PedidoConfirmado> */
            public array $recibidos = [];

            public function update(PedidoConfirmado $evento): void
            {
                $this->recibidos[] = $evento;
            }
        };
    }

    public function test_notify_avisa_a_todos_los_observadores_suscritos(): void
    {
        $notificador = new PedidoNotificador();
        $primero = $this->espia();
        $segundo = $this->espia();
        $evento = $this->evento();

        $notificador->attach($primero);
        $notificador->attach($segundo);
        $notificador->notify($evento);

        $this->assertSame([$evento], $primero->recibidos);
        $this->assertSame([$evento], $segundo->recibidos);
    }

    public function test_detach_retira_solo_al_observador_indicado(): void
    {
        $notificador = new PedidoNotificador();
        $retirado = $this->espia();
        $activo = $this->espia();

        $notificador->attach($retirado);
        $notificador->attach($activo);
        $notificador->detach($retirado);
        $notificador->notify($this->evento());

        $this->assertCount(0, $retirado->recibidos);
        $this->assertCount(1, $activo->recibidos);
    }

    public function test_attach_no_duplica_la_misma_instancia(): void
    {
        $notificador = new PedidoNotificador();
        $observador = $this->espia();

        $notificador->attach($observador);
        $notificador->attach($observador);
        $notificador->notify($this->evento());

        $this->assertCount(1, $observador->recibidos);
    }

    public function test_el_fallo_de_un_observador_no_detiene_a_los_demas(): void
    {
        $notificador = new PedidoNotificador();
        $siguiente = $this->espia();

        $notificador->attach(new class implements PedidoObserver {
            public function update(PedidoConfirmado $evento): void
            {
                throw new RuntimeException('Fallo simulado.');
            }
        });
        $notificador->attach($siguiente);
        $notificador->notify($this->evento());

        $this->assertCount(1, $siguiente->recibidos);
    }
}
