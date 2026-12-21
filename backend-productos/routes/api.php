<?php

use App\Http\Controllers\Api\AlmacenController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoriaController;
use App\Http\Controllers\Api\InventarioController;
use App\Http\Controllers\Api\ProductoController;
use App\Http\Controllers\Api\ProveedorController;
use Illuminate\Support\Facades\Route;

// Público
Route::post('/login', [AuthController::class, 'login']);
//Route::get('/debug-productos', [ProductoController::class, 'index']);
// Protegido con Sanctum (token bearer)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::apiResource('categorias', CategoriaController::class);
    Route::apiResource('proveedores', ProveedorController::class);
    Route::get('/almacenes', [AlmacenController::class, 'index']);

    Route::apiResource('productos', ProductoController::class);

   Route::get('/almacenes', [InventarioController::class, 'almacenes']);
    Route::get('/inventario', [InventarioController::class, 'index']);    
    Route::get('/productos/{producto}/inventario', [InventarioController::class, 'porProducto']);
    Route::put('/inventario/{inventario}', [InventarioController::class, 'update']);

});
