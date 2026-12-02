<?php

namespace App\Providers;

use App\Observers\Pedidos\CorreoObserver;
use App\Observers\Pedidos\InventarioObserver;
use App\Observers\Pedidos\NotificacionObserver;
use App\Observers\Pedidos\PedidoNotificador;
use App\Observers\Pedidos\PedidoSubject;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Patrón Observer: aquí se suscriben los observadores.
        // Agregar o quitar uno no modifica PedidoService.
        $this->app->singleton(
            PedidoSubject::class,
            function (Application $app): PedidoSubject {
                $notificador = new PedidoNotificador();

                $notificador->attach($app->make(CorreoObserver::class));
                $notificador->attach($app->make(InventarioObserver::class));
                $notificador->attach($app->make(NotificacionObserver::class));

                return $notificador;
            }
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
