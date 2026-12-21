# App de Productos — KN Digital (Frenos y Embragues Vargas)

App para crear y editar productos desde el celular, con toma de foto,
relacionados a categorías y proveedores, y con creación automática del
registro de inventario (relación productos ↔ almacenes).

Backend: Laravel (API REST) · Frontend: Vue 3 (mobile-first, se usa desde
el navegador del celular).

**No se crea base de datos nueva.** Se conecta directamente a
`kndigital7x_bdvargas` (tablas productos, categorias, proveedores,
inventario, almacenes, usuarios), tal como está en el dump que compartiste.

## Estructura entregada

```
backend/    -> archivos para copiar dentro de un proyecto Laravel nuevo
frontend/   -> proyecto Vue 3 + Vite completo
```

## 1) Backend (Laravel)

En tu máquina (este entorno no tiene acceso a Packagist, así que la
instalación de Laravel debes hacerla tú):

```bash
composer create-project laravel/laravel backend-productos
cd backend-productos
composer require laravel/sanctum
php artisan install:api   # o: php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"
```

Copia el contenido de la carpeta `backend/` de este entregable dentro del
proyecto recién creado (sobrescribe `routes/api.php` y `config/cors.php`,
agrega los archivos de `app/Models` y `app/Http/Controllers/Api`).

Configura tu `.env` con los datos reales de conexión a
`kndigital7x_bdvargas` (usa `backend/.env.example` como referencia) y en
`config/auth.php` agrega el guard para la tabla `usuarios`:

```php
'guards' => [
    'web' => ['driver' => 'session', 'provider' => 'usuarios'],
    'sanctum' => ['driver' => 'sanctum', 'provider' => 'usuarios'],
],
'providers' => [
    'usuarios' => ['driver' => 'eloquent', 'model' => App\Models\Usuario::class],
],
```

Luego:

```bash
php artisan migrate          # solo crea personal_access_tokens (Sanctum), ver database/migrations/README.md
php artisan storage:link     # para que las fotos sean accesibles desde /storage/...
php artisan serve --host 0.0.0.0 --port 8000
```

⚠️ Revisa `AuthController::login()`: si las contraseñas de `usuarios`
no fueron generadas con `password_hash()`/bcrypt en el sistema PHP
original, ajusta la verificación de contraseña.

## 2) Frontend (Vue)

```bash
cd frontend
npm install
cp .env.example .env   # ajusta VITE_API_URL a la IP/dominio real del backend
npm run dev -- --host  # --host permite abrirlo desde el celular en la misma red WiFi
```

Desde el celular, abre `http://<IP-de-tu-PC>:5173` en el navegador
(Chrome/Safari). Al tocar "Tomar foto" en el formulario de producto se
abre directamente la cámara trasera del dispositivo gracias al atributo
`capture="environment"` del input de archivo — no requiere permisos
especiales ni una app nativa.

Para producción, generar el build con `npm run build` y subir la carpeta
`dist/` a tu hosting (por ejemplo junto al backend en
kndigitalsystem.com), usando HTTPS — los navegadores móviles solo
permiten acceso a la cámara en `https://` o `localhost`.

## Flujo de uso

1. Login con un usuario de la tabla `usuarios`.
2. Antes de crear productos, registra al menos una **categoría** y un
   **proveedor** (pantallas correspondientes).
3. "Productos" → botón **+** → completa código, descripción, precios,
   categoría, proveedor, toma la foto y opcionalmente elige el almacén y
   el stock inicial (esto crea el registro correspondiente en
   `inventario`).
4. Tocar un producto de la lista lo abre en modo edición (incluye
   reemplazar la foto).

## Notas técnicas

- Autenticación por token (Laravel Sanctum), guardado en `localStorage`.
- Las fotos se guardan en `storage/app/public/productos` y se sirven vía
  el disco `public` (`php artisan storage:link`).
- El borrado de productos es lógico (`estado = 0`), igual que el resto
  del sistema kndigital existente — no se elimina el registro físico.
- CORS está abierto (`*`) en `config/cors.php` para simplificar pruebas;
  restringe `allowed_origins` al dominio real antes de producción.
"# kndigital-productos-app" 
