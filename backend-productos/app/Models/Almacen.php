<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Almacen extends Model
{
    protected $table = 'almacenes';
    public $timestamps = false;

    protected $fillable = ['nombre', 'id_local', 'estado'];

    public function inventario()
    {
        return $this->hasMany(Inventario::class, 'id_almacen');
    }
}
