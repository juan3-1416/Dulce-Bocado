<?php

namespace App\Observers\Pedidos;

use App\Models\PedidoReaccion;
use Closure;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Guarda el resultado de cada observador y evita repetir
 * una reacción terminada si el mismo evento llega otra vez.
 */
class RegistroReacciones
{
    /**
     * @param Closure(): array{estado: string, mensaje: string} $accion
     */
    public function ejecutarUnaVez(
        PedidoConfirmado $evento,
        string $observador,
        Closure $accion
    ): void {
        $clave = [
            'evento_id' => $evento->eventoId,
            'observador' => $observador,
        ];

        PedidoReaccion::query()->insertOrIgnore([
            ...$clave,
            'id_pedido' => $evento->pedidoId,
            'estado' => PedidoReaccion::PENDIENTE,
            'mensaje' => 'Pendiente de procesar.',
            'intentos' => 0,
            'fecha_creacion' => now(),
            'fecha_actualizacion' => now(),
        ]);

        $error = DB::transaction(function () use ($clave, $accion): ?Throwable {
            $reaccion = PedidoReaccion::query()
                ->where($clave)
                ->lockForUpdate()
                ->firstOrFail();

            if ($reaccion->estaTerminada()) {
                return null;
            }

            $error = null;

            try {
                $resultado = $accion();
            } catch (Throwable $e) {
                $error = $e;
                $resultado = [
                    'estado' => PedidoReaccion::FALLIDA,
                    'mensaje' => 'No se pudo completar. Se puede reintentar.',
                ];
            }

            $reaccion->fill($resultado);
            $reaccion->intentos++;
            $reaccion->save();

            return $error;
        });

        // Se lanza después de guardar el fallo; el sujeto lo registra en el log.
        if ($error !== null) {
            throw $error;
        }
    }
}
