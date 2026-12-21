<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use Illuminate\Http\Request;

class CategoriaController extends Controller
{
    public function index()
    {
        return Categoria::orderBy('categoria')->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'categoria' => 'required|string|max:255',
        ]);

        $categoria = Categoria::create($data);
        return response()->json($categoria, 201);
    }

    public function show(Categoria $categorium)
    {
        return $categorium;
    }

    public function update(Request $request, Categoria $categorium)
    {
        $data = $request->validate([
            'categoria' => 'required|string|max:255',
        ]);
        $categorium->update($data);
        return $categorium;
    }

    public function destroy(Categoria $categorium)
    {
        $categorium->delete();
        return response()->json(['ok' => true]);
    }
}
