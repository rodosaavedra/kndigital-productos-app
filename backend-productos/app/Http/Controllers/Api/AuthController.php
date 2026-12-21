<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use Illuminate\Http\Request;
//use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    // POST /api/login  { usuario, password }
    public function login(Request $request)
    {
        $data = $request->validate([
            'usuario' => 'required|string',
            'password' => 'required|string',
        ]);

        $usuario = Usuario::where('usuario', $data['usuario'])->first();

        // NOTA: los `usuarios` fueron creados por el sistema PHP original
        // (posmovil). Si el hash guardado no es bcrypt, cambia esta
        // verificación por la que use ese sistema (p.ej. password_verify
        // ya es compatible con Hash::check si se usó password_hash()).
        //if (!$usuario || !Hash::check($data['password'], $usuario->password)) {
        if (!$usuario || !password_verify($data['password'], $usuario->password)) {        
            throw ValidationException::withMessages([
                'usuario' => ['Usuario o contraseña incorrectos.'],
            ]);
        }

        if ((int) $usuario->estado !== 1) {
            throw ValidationException::withMessages([
                'usuario' => ['Usuario deshabilitado.'],
            ]);
        }

        $usuario->ultimo_login = now();
        $usuario->save();

        $token = $usuario->createToken('app-productos')->plainTextToken;

        return response()->json([
            'token' => $token,
            'usuario' => [
                'id' => $usuario->id,
                'nombre' => $usuario->nombre,
                'usuario' => $usuario->usuario,
                'perfil' => $usuario->perfil,
                'id_local' => $usuario->id_local,
            ],
        ]);
    }

    // POST /api/logout
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['ok' => true]);
    }

    // GET /api/me
    public function me(Request $request)
    {
        return response()->json($request->user());
    }
}
