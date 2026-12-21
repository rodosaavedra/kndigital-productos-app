<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{
    protected $table = 'productos';
    public $timestamps = false; // la tabla ya maneja `fecha` con default/on update

    protected $fillable = [
        'id_categoria', 'codigo', 'descripcion', 'imagen', 'stock',
        'precio_compra', 'precio_venta', 'ventas', 'compras',
        'id_proveedor', 'estado', 'marca', 'industria', 'fmsi',
        'lista1', 'lista2', 'lista3', 'diamexterno', 'diamcubo',
        'nrodiente', 'nvocodigo',
    ];

    // URL pública completa de la foto, lista para el frontend
    protected $appends = ['imagen_url'];

    // Ruta relativa de la imagen por defecto en el sistema viejo (posv8),
    // usada cuando el producto no tiene foto propia.
    public const IMAGEN_POR_DEFECTO = 'vistas/img/productos/default/anonymous.png';

    public function getImagenUrlAttribute(): ?string
    {
        // Si el producto no tiene foto propia, usamos la imagen por defecto
        // del sistema viejo en vez de dejarlo sin imagen.
        $ruta = $this->imagen ?: self::IMAGEN_POR_DEFECTO;

        // Rutas tipo "vistas/img/productos/..." viven físicamente en OTRO
        // servidor/carpeta (htdocs/posv8), no en el storage de esta app.
        if (str_starts_with($ruta, 'vistas/')) {
            $baseLegado = rtrim(config('services.legacy_assets_url'), '/');
            return $baseLegado . '/' . ltrim($ruta, '/');
        }

        // Fotos nuevas subidas desde esta app Laravel/Vue (van a storage/app/public)
        return asset('storage/' . $ruta);
    }

    public function categoria()
    {
        return $this->belongsTo(Categoria::class, 'id_categoria');
    }

    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class, 'id_proveedor');
    }

    public function inventarios()
    {
        return $this->hasMany(Inventario::class, 'id_producto');
    }
}