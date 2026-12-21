<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Inventario;
use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductoController extends Controller
{
    // GET /api/productos?buscar=...&id_categoria=...
    public function index(Request $request)
    {
        $query = Producto::with(['categoria', 'proveedor'])
            ->where('estado', 1);

        if ($buscar = $request->query('buscar')) {
            $query->where(function ($q) use ($buscar) {
                $q->where('codigo', 'like', "%{$buscar}%")
                  ->orWhere('descripcion', 'like', "%{$buscar}%")
                  ->orWhere('marca', 'like', "%{$buscar}%");
            });
        }

        if ($idCategoria = $request->query('id_categoria')) {
            $query->where('id_categoria', $idCategoria);
        }

        return $query->orderByDesc('id')->paginate(20);
    }

    public function show(Producto $producto)
    {
        return $producto->load(['categoria', 'proveedor', 'inventarios.almacen']);
    }

    // POST /api/productos  (multipart/form-data, incluye "foto")
    public function store(Request $request)
    {
        $data = $this->validated($request);

        return DB::transaction(function () use ($request, $data) {
            if ($request->hasFile('foto')) {
                $data['imagen'] = $this->guardarFoto($request);
            }

            $producto = Producto::create($data);

            // Si se indicó almacén, se crea también el registro de inventario
            // (inventario está relacionado con productos y almacenes)
            if ($request->filled('id_almacen')) {
                Inventario::create([
                    'id_local' => $request->input('id_local', 1),
                    'id_almacen' => $request->input('id_almacen'),
                    'id_producto' => $producto->id,
                    'cod_producto' => $producto->codigo,
                    'descripcion' => $producto->descripcion,
                    'stock' => $request->input('stock_inicial', 0),
                    'estado' => 1,
                    'stock_minimo' => $request->input('stock_minimo', 5),
                ]);
            }

            return response()->json($producto->load(['categoria', 'proveedor']), 201);
        });
    }

    // POST /api/productos/{producto}?_method=PUT (multipart, para poder mandar "foto")
    public function update(Request $request, Producto $producto)
    {
        $data = $this->validated($request, $producto->id);

        if ($request->hasFile('foto')) {
            $this->borrarFotoAnterior($producto);
            $data['imagen'] = $this->guardarFoto($request);
        }

        $producto->update($data);

        return $producto->load(['categoria', 'proveedor']);
    }

    // Baja lógica (no se borra físicamente, igual que el resto del sistema)
    public function destroy(Producto $producto)
    {
        $producto->update(['estado' => 0]);
        return response()->json(['ok' => true]);
    }

    private function validated(Request $request, ?int $ignorarId = null): array
    {
        return $request->validate([
            'id_categoria' => 'required|integer|exists:categorias,id',
            'id_proveedor' => 'required|integer|exists:proveedores,id',
            'codigo' => 'required|string|max:150',
            'descripcion' => 'required|string|max:255',
            'marca' => 'nullable|string|max:255',
            'precio_compra' => 'required|numeric|min:0',
            'precio_venta' => 'required|numeric|min:0',
            'stock' => 'nullable|integer|min:0',
            'foto' => 'nullable|image|max:5120', // 5 MB, viene de la cámara del celular
        ]);
    }

    private function guardarFoto(Request $request): string
    {
        // Se guarda en storage/app/public/productos y queda accesible como
        // /storage/productos/xxxx.jpg (php artisan storage:link)
        return $request->file('foto')->store('productos', 'public');
    }

    private function borrarFotoAnterior(Producto $producto): void
    {
        if ($producto->imagen && Storage::disk('public')->exists($producto->imagen)) {
            Storage::disk('public')->delete($producto->imagen);
        }
    }
}
