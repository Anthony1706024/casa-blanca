<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Recibo extends Model
{
    // Nombre con el que sale la venta varios en el comprobante y en las listas
    public const VENTA_VARIOS = 'Venta varios / sin detalle';

    // Medios de pago permitidos en una venta varios
    public const METODOS_VARIOS = ['efectivo', 'yape'];

    protected $fillable = ['pedido_id', 'cajero_id', 'total', 'regularizacion', 'nota'];

    protected $casts = ['regularizacion' => 'boolean'];

    public function pedido()
    {
        return $this->belongsTo(Pedido::class);
    }

    public function cajero()
    {
        return $this->belongsTo(User::class, 'cajero_id');
    }

    public function pagos()
    {
        return $this->hasMany(Pago::class);
    }

    public function getNumeroAttribute()
    {
        return 'RC-'.str_pad($this->id, 6, '0', STR_PAD_LEFT);
    }
}
