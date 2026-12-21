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
                  ->orWhere('descripcion', 'like', "%{$buscar}%");
                  // 'marca' quitado temporalmente: esa columna no existe en
                  // la tabla `productos` real (bdvargas). Pendiente confirmar
                  // el esquema completo antes de restaurarla o quitarla del todo.
            });
        }

        if ($idCategoria = $request->query('id_categoria')) {
            $query->where('id_categoria', $idCategoria);
        }

        // MODO DEBUG TEMPORAL: agrega ?debug=1 a la URL para ver, sin el
        // filtro de estado, cuántos productos coinciden realmente con la
        // búsqueda. Bórralo una vez que confirmes el problema.
        if ($request->boolean('debug')) {
            $sinFiltroEstado = Producto::query();
            if ($buscar) {
                $sinFiltroEstado->where(function ($q) use ($buscar) {
                    $q->where('codigo', 'like', "%{$buscar}%")
                      ->orWhere('descripcion', 'like', "%{$buscar}%")
                      ->orWhere('marca', 'like', "%{$buscar}%");
                });
            }
            return response()->json([
                'buscar' => $buscar,
                'coincidencias_con_filtro_estado_1' => (clone $query)->count(),
                'coincidencias_totales_sin_filtro_estado' => $sinFiltroEstado->count(),
                'muestra_sin_filtro_estado' => $sinFiltroEstado->limit(5)->get(['id', 'codigo', 'descripcion', 'estado']),
            ]);
        }

        return $query->orderByDesc('id')->paginate(20);
    }

    public function show(Producto $producto)
    {
        return $producto->load(['categoria', 'proveedor', 'inventarios.almacen']);
    }

    // POST /api/productos  (multipart/form-data, incluye "foto")
    /*  public function store(Request $request)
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
    }*/


    public function store(Request $request)
    {
        $data = $this->validated($request);

        return DB::transaction(function () use ($request, $data) {
            if ($request->hasFile('foto')) {
                $data['imagen'] = $this->guardarFoto($request);
            }

            $producto = Producto::create($data);

            if ($request->filled('id_almacen')) {
                $idAlmacen    = $request->input('id_almacen');
                $idLocal      = $request->input('id_local', 1);
                $stockInicial = (float) $request->input('stock_inicial', 0);
                $stockMinimo  = $request->input('stock_minimo', 5);

                Inventario::create([
                    'id_local'     => $idLocal,
                    'id_almacen'   => $idAlmacen,
                    'id_producto'  => $producto->id,
                    'cod_producto' => $producto->codigo,
                    'descripcion'  => $producto->descripcion,
                    'stock'        => $stockInicial,
                    'estado'       => 1,
                    'stock_minimo' => $stockMinimo,
                ]);

                $this->registrarKardexInicial($producto, $idAlmacen, $stockInicial, $request);
            }

            return response()->json($producto->load(['categoria', 'proveedor']), 201);
        });
    }

    private function registrarKardexInicial(Producto $producto, int $idAlmacen, float $stockInicial, Request $request): void
    {
        $fecha      = now()->toDateString();
        $idUsuario  = $request->input('id_usuario', auth()->id());
        $usuario    = $request->input('usuario', optional(auth()->user())->name ?? '');

        // Correlativo de cab_kardex.codigo con bloqueo para evitar carreras
        $codKardex = (DB::table('cab_kardex')->lockForUpdate()->max('codigo') ?? 0) + 1;

        // 1) reg_trans
        DB::table('reg_trans')->insert([
            'cod_trans'  => $codKardex,
            'movto'      => 'INVENTARIOS',
            'tipo_ope'   => 'registro',
            'id_usuario' => $idUsuario,
            'usuario'    => $usuario,
            'fecha'      => now(),
            'fecha_ope'  => now(),
            'hora_ope'   => now(),
        ]);

        // 2) cab_kardex (cabecera)
        $productosJson = json_encode([[
            'id'          => $producto->id,
            'codigo'      => $producto->codigo,
            'descripcion' => $producto->descripcion,
            'cantidad'    => $stockInicial,
        ]]);

        DB::table('cab_kardex')->insert([
            'codigo'       => $codKardex,
            'id_respon'    => $idUsuario,
            'id_almacen'   => $idAlmacen,
            'nrotrans_ini' => 0,
            'productos'    => $productosJson,
            'fecha'        => $fecha,
            'tipo_trans'   => 'INGRESO',
            'motivo'       => 'INGRESO INICIAL',
            'glosa'        => 'Inventario inicial producto ' . $producto->descripcion . ' Nro.: 0',
            'estado'       => 1,
        ]);

        // 3) kardex (detalle)
        DB::table('kardex')->insert([
            'id_kardex'    => $codKardex,
            'id_almacen'   => $idAlmacen,
            'id_producto'  => $producto->id,
            'cod_producto' => $producto->codigo,
            'descripcion'  => $producto->descripcion,
            'codigo'       => 0,
            'fecha'        => $fecha,
            'movto'        => 'INGRESO',
            'ingreso'      => $stockInicial,
            'egreso'       => 0,
            'saldo'        => $stockInicial,
            'estado'       => 1,
        ]);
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
        $archivo = $request->file('foto');
        $nombreArchivo = uniqid('prod_') . '_' . time() . '.' . $archivo->getClientOriginalExtension();

        // Se guarda FÍSICAMENTE dentro del proyecto PHP viejo (posv8), en la
        // misma carpeta que usa ese sistema para las fotos de productos —
        // así todo queda unificado en un solo lugar.
        Storage::disk('productos_legado')->putFileAs('', $archivo, $nombreArchivo);

        // Se guarda en la BD con el mismo formato de ruta que usan las fotos
        // viejas ("vistas/img/productos/..."), para que imagen_url() la
        // resuelva exactamente igual que cualquier foto de posv8.
        return 'vistas/img/productos/' . $nombreArchivo;
    }

    private function borrarFotoAnterior(Producto $producto): void
    {
        if (!$producto->imagen || $producto->imagen === Producto::IMAGEN_POR_DEFECTO) {
            return; // nunca borrar la imagen por defecto compartida
        }

        if (str_starts_with($producto->imagen, 'vistas/img/productos/')) {
            $nombreArchivo = basename($producto->imagen);
            if (Storage::disk('productos_legado')->exists($nombreArchivo)) {
                Storage::disk('productos_legado')->delete($nombreArchivo);
            }
        }
    }
}