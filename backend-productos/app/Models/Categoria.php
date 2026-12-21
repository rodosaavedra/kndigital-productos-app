<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Categoria extends Model
{
    protected $table = 'categorias';
    public $timestamps = false; // fecha se maneja con default en la BD

    protected $fillable = ['categoria'];

    public function productos()
    {
        return $this->hasMany(Producto::class, 'id_categoria');
    }
}
