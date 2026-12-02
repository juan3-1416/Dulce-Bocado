<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PedidoReaccion extends Model
{
    public const PENDIENTE = 'PENDIENTE';
    public const COMPLETADA = 'COMPLETADA';
    public const OMITIDA = 'OMITIDA';
    public const FALLIDA = 'FALLIDA';

    protected $table = 'pedido_reaccion';
    protected $primaryKey = 'id_pedido_reaccion';

    public const CREATED_AT = 'fecha_creacion';
    public const UPDATED_AT = 'fecha_actualizacion';

    protected $fillable = [
        'evento_id',
        'id_pedido',
        'observador',
        'estado',
        'mensaje',
        'intentos',
    ];

    protected function casts(): array
    {
        return [
            'intentos' => 'integer',
        ];
    }

    public function estaTerminada(): bool
    {
        return in_array(
            $this->estado,
            [self::COMPLETADA, self::OMITIDA],
            true
        );
    }
}
