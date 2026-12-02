<?php

namespace Tests\Feature;

use App\Mail\PedidoConfirmadoMail;
use App\Models\Pedido;
use App\Models\PedidoReaccion;
use App\Observers\Pedidos\CorreoObserver;
use App\Observers\Pedidos\PedidoConfirmado;
use App\Observers\Pedidos\PedidoNotificador;
use App\Observers\Pedidos\PedidoObserver;
use App\Observers\Pedidos\PedidoSubject;
use App\Services\Pedidos\PedidoException;
use App\Services\Pedidos\PedidoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

/**
 * Casos del plan de validación del informe (sección 9).
 */
class PedidoObserverTest extends TestCase
{
    use RefreshDatabase;

    private bool $clientesDisponible = true;

    protected function beforeRefreshingDatabase()
    {
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            throw new RuntimeException('Esta suite solo puede usar SQLite en memoria.');
        }
    }

    protected function migrateFreshUsing()
    {
        return ['--database' => 'sqlite'];
    }

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.security.url', 'http://security-service:8000');
        config()->set('services.security.key', 'security-test');
        config()->set('services.customer.url', 'http://customer-service:8000');
        config()->set('services.customer.key', 'customer-test');

        Mail::fake();
        Http::preventStrayRequests();
        Http::fake(function ($request) {
            if (str_contains($request->url(), '/api/internal/introspect')) {
                return Http::response(['usuario' => [
                    'id_usuario' => 17,
                    'activo' => true,
                    'permisos' => ['pedidos.gestionar_pedido', 'pedidos.gestionar_estado_entrega'],
                ]]);
            }

            if (str_contains($request->url(), '/api/clientes/42')) {
                return $this->clientesDisponible
                    ? Http::response(['cliente' => [
                        'id_cliente' => 42,
                        'estado' => true,
                        'nombre' => 'Ana',
                        'apellido' => 'Paz',
                        'correo_electronico' => 'ana@dulcebocado.test',
                    ]])
                    : Http::response([], 503);
            }

            return Http::response([], 404);
        });

        $this->withToken('token-test');
    }

    private function crearPedido(bool $ocasional = false): Pedido
    {
        $pedido = Pedido::create([
            'id_cliente' => $ocasional ? null : 42,
            'nombre_cliente_snapshot' => $ocasional ? null : 'Ana Paz',
            'nombre_cliente_ocasional' => $ocasional ? 'Luis' : null,
            'id_usuario' => 17,
            'fecha_pedido' => now(),
            'fecha_entrega' => now()->addDays(3)->toDateString(),
            'hora_entrega' => '12:00',
            'total' => '20.50',
            'moneda' => 'BOB',
            'estado' => 'PROGRAMADO',
        ]);

        $pedido->detalles()->create([
            'presentacion_id' => 15,
            'nombre_producto_snapshot' => 'Torta',
            'nombre_presentacion_snapshot' => 'Mediana',
            'precio_unitario_snapshot' => '10.25',
            'cantidad' => 2,
            'costo_personalizacion' => 0,
            'subtotal' => '20.50',
        ]);

        return $pedido;
    }

    private function confirmar(Pedido $pedido)
    {
        return $this->patchJson(
            "/api/pedidos/{$pedido->id_pedido}/estado",
            ['estado' => 'EN_PROCESO']
        );
    }

    private function espia(): PedidoObserver
    {
        return new class implements PedidoObserver {
            public int $avisos = 0;
            public ?string $estadoGuardado = null;
            public ?int $nivelTransaccion = null;

            public function update(PedidoConfirmado $evento): void
            {
                $this->avisos++;
                $this->estadoGuardado = Pedido::findOrFail($evento->pedidoId)->estado;
                $this->nivelTransaccion = DB::transactionLevel();
            }
        };
    }

    public function test_confirmacion_valida_notifica_a_los_tres_observadores(): void
    {
        $pedido = $this->crearPedido();

        $this->confirmar($pedido)->assertOk()
            ->assertJsonPath('pedido.estado', 'EN_PROCESO');

        $respuesta = $this->getJson("/api/pedidos/{$pedido->id_pedido}/reacciones")
            ->assertOk()
            ->assertJsonCount(3, 'reacciones');

        $this->assertEqualsCanonicalizing(
            ['CorreoObserver', 'InventarioObserver', 'NotificacionObserver'],
            array_column($respuesta->json('reacciones'), 'observador')
        );
        $this->assertSame(3, PedidoReaccion::where('estado', 'COMPLETADA')->count());
        $this->assertStringContainsString(
            '2 x Torta (Mediana)',
            PedidoReaccion::where('observador', 'InventarioObserver')->value('mensaje')
        );

        Mail::assertSent(
            PedidoConfirmadoMail::class,
            fn (PedidoConfirmadoMail $mail): bool => $mail->hasTo('ana@dulcebocado.test')
                && str_contains($mail->render(), 'Ana Paz')
        );
    }

    public function test_transicion_invalida_no_emite_avisos(): void
    {
        $pedido = $this->crearPedido();
        $this->confirmar($pedido)->assertOk();

        // Un segundo clic no vuelve a confirmar ni a notificar.
        $this->confirmar($pedido)->assertStatus(409);

        $this->assertDatabaseCount('pedido_reaccion', 3);
        $this->assertSame(3, (int) PedidoReaccion::sum('intentos'));
        Mail::assertSent(PedidoConfirmadoMail::class, 1);
    }

    public function test_cancelar_un_pedido_no_emite_la_confirmacion(): void
    {
        $pedido = $this->crearPedido();

        $this->patchJson("/api/pedidos/{$pedido->id_pedido}/estado", [
            'estado' => 'CANCELADO',
            'motivo_cancelacion' => 'Solicitud del cliente',
        ])->assertOk();

        $this->assertDatabaseCount('pedido_reaccion', 0);
        Mail::assertNothingSent();
    }

    public function test_transaccion_revertida_no_emite_avisos(): void
    {
        $pedido = $this->crearPedido();
        $espia = $this->espia();
        $this->app->make(PedidoSubject::class)->attach($espia);

        // Falla después del UPDATE, pero antes de terminar la transacción.
        Pedido::updated(function (): void {
            throw new RuntimeException('Fallo simulado antes del commit.');
        });

        try {
            $this->app->make(PedidoService::class)
                ->cambiarEstado($pedido, ['estado' => 'EN_PROCESO'], 17);
            $this->fail('La transacción debía fallar.');
        } catch (RuntimeException $e) {
            $this->assertSame('Fallo simulado antes del commit.', $e->getMessage());
        } finally {
            Pedido::flushEventListeners();
        }

        $this->assertSame('PROGRAMADO', $pedido->fresh()->estado);
        $this->assertSame(0, $espia->avisos);
        $this->assertDatabaseCount('pedido_reaccion', 0);
        Mail::assertNothingSent();
    }

    public function test_nuevo_observador_recibe_el_evento_despues_de_guardar(): void
    {
        $pedido = $this->crearPedido();
        $nuevo = $this->espia();
        $nivelInicial = DB::transactionLevel();

        // Se suscribe sin modificar Pedido ni PedidoService.
        $this->app->make(PedidoSubject::class)->attach($nuevo);
        $this->confirmar($pedido)->assertOk();

        $this->assertSame(1, $nuevo->avisos);
        $this->assertSame('EN_PROCESO', $nuevo->estadoGuardado);
        // La transacción de PedidoService ya terminó al notificar.
        $this->assertSame($nivelInicial, $nuevo->nivelTransaccion);
    }

    public function test_observador_retirado_no_reacciona_y_los_demas_si(): void
    {
        $pedido = $this->crearPedido();
        $correo = $this->app->make(CorreoObserver::class);
        $activo = $this->espia();

        $notificador = new PedidoNotificador();
        $notificador->attach($correo);
        $notificador->attach($activo);
        $notificador->detach($correo);
        $this->app->instance(PedidoSubject::class, $notificador);

        $this->confirmar($pedido)->assertOk();

        $this->assertSame(1, $activo->avisos);
        Mail::assertNothingSent();
    }

    public function test_evento_duplicado_no_repite_reacciones(): void
    {
        $pedido = $this->crearPedido();
        $this->confirmar($pedido)->assertOk();

        $this->artisan('pedidos:reintentar-reacciones', ['pedido' => $pedido->id_pedido])
            ->assertSuccessful();

        $this->assertDatabaseCount('pedido_reaccion', 3);
        $this->assertSame(3, (int) PedidoReaccion::sum('intentos'));
        Mail::assertSent(PedidoConfirmadoMail::class, 1);
    }

    public function test_fallo_de_correo_se_registra_y_se_puede_reintentar(): void
    {
        $pedido = $this->crearPedido();
        $this->clientesDisponible = false;

        // El pedido se confirma aunque falle el correo.
        $this->confirmar($pedido)->assertOk()
            ->assertJsonPath('pedido.estado', 'EN_PROCESO');

        $this->assertDatabaseHas('pedido_reaccion', [
            'observador' => 'CorreoObserver',
            'estado' => 'FALLIDA',
            'intentos' => 1,
        ]);
        $this->assertSame(2, PedidoReaccion::where('estado', 'COMPLETADA')->count());
        Mail::assertNothingSent();

        $this->clientesDisponible = true;
        $this->artisan('pedidos:reintentar-reacciones', ['pedido' => $pedido->id_pedido])
            ->assertSuccessful();

        $this->assertDatabaseHas('pedido_reaccion', [
            'observador' => 'CorreoObserver',
            'estado' => 'COMPLETADA',
            'intentos' => 2,
        ]);
        // Las reacciones que ya habían terminado no se repiten.
        $this->assertSame(
            2,
            PedidoReaccion::where('observador', '!=', 'CorreoObserver')
                ->where('intentos', 1)
                ->count()
        );
        Mail::assertSent(PedidoConfirmadoMail::class, 1);
    }

    public function test_cliente_ocasional_omite_el_correo(): void
    {
        $pedido = $this->crearPedido(ocasional: true);

        $this->confirmar($pedido)->assertOk();

        $this->assertDatabaseHas('pedido_reaccion', [
            'observador' => 'CorreoObserver',
            'estado' => 'OMITIDA',
        ]);
        Mail::assertNothingSent();
    }

    public function test_no_se_reintenta_un_pedido_sin_confirmar(): void
    {
        $pedido = $this->crearPedido();

        $this->artisan('pedidos:reintentar-reacciones', ['pedido' => $pedido->id_pedido])
            ->assertFailed();

        $this->assertDatabaseCount('pedido_reaccion', 0);
    }
}
