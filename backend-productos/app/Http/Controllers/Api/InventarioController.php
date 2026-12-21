<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Almacen;
use App\Models\Inventario;
use Illuminate\Http\Request;

class InventarioController extends Controller
{
    // GET /api/productos/{producto}/inventario
    public function porProducto(int $productoId)
    {
        return Inventario::with('almacen')
            ->where('id_producto', $productoId)
            ->get();
    }

    // PUT /api/inventario/{inventario}  { stock, stock_minimo }
    public function update(Request $request, Inventario $inventario)
    {
        $data = $request->validate([
            'stock' => 'required|numeric|min:0',
            'stock_minimo' => 'nullable|integer|min:0',
        ]);
        $inventario->update($data);
        return $inventario;
    }

     public function almacenes()
    {
        return response()->json(Almacen::orderBy('nombre')->get());
    }

    // GET /api/inventario?id_almacen=4 -> stock de productos en ese almacén
    public function index(Request $request)
    {
        $request->validate([
            'id_almacen' => 'required|integer|exists:almacenes,id',
        ]);

        $inventario = Inventario::with('producto')
            ->where('id_almacen', $request->id_almacen)
            ->where('estado', 1)
            ->when($request->filled('buscar'), function ($query) use ($request) {
                $texto = $request->buscar;
                $query->where(function ($q) use ($texto) {
                    $q->where('cod_producto', 'like', "%{$texto}%")
                      ->orWhere('descripcion', 'like', "%{$texto}%");
                });
            })
            ->orderBy('descripcion')
            ->paginate($request->input('per_page', 20));

        return response()->json($inventario);
    }
}
