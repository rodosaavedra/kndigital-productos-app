<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Almacen;

class AlmacenController extends Controller
{
    // Solo lectura: los almacenes se administran en el sistema posmovil existente
    public function index()
    {
        return Almacen::where('estado', 1)->orderBy('nombre')->get();
    }
}
