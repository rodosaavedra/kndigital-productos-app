<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Modelo de acceso a la tabla `usuarios` (ya existente en la BD).
 * Se usa como modelo de autenticación (guard "usuarios") en vez del
 * modelo User por defecto de Laravel.
 */
class Usuario extends Authenticatable
{
    use HasApiTokens;

    protected $table = 'usuarios';
    public $timestamps = false;

    protected $fillable = [
        'nombre', 'usuario', 'password', 'perfil', 'foto',
        'estado', 'ultimo_login', 'stock_id', 'id_local',
    ];

    protected $hidden = ['password'];

    // La tabla usa `usuario` como login, no `email`
    public function getAuthPassword()
    {
        return $this->password;
    }
    public function getAuthUser()
    {
        return $this->usuario;
    }
}
