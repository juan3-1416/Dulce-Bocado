<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pedido_reaccion', function (Blueprint $table) {
            $table->bigIncrements('id_pedido_reaccion');
            $table->string('evento_id', 80);
            $table->unsignedBigInteger('id_pedido');
            $table->string('observador', 60);
            $table->string('estado', 20);
            $table->text('mensaje');
            $table->unsignedInteger('intentos')->default(0);
            $table->timestamp('fecha_creacion')->useCurrent();
            $table->timestamp('fecha_actualizacion')->useCurrent();

            // Una sola reacción por evento y observador.
            $table->unique(['evento_id', 'observador']);

            $table->foreign('id_pedido')
                ->references('id_pedido')
                ->on('pedido')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pedido_reaccion');
    }
};
