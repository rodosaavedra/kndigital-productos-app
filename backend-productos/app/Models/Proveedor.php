<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Proveedor extends Model
{
    protected $table = 'proveedores';
    public $timestamps = false;

    protected $fillable = [
        'nombre', 'documento', 'email', 'telefono', 'direccion',
        'fecha_nacimiento', 'compras', 'ultima_compra', 'deuda',
    ];

    public function productos()
    {
        return $this->hasMany(Producto::class, 'id_proveedor');
    }
}
