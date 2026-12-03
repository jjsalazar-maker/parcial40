<?php

namespace App\Controllers;

use App\Models\User;
use App\Validators\AuthValidator;
use Illuminate\Database\Eloquent\Collection;
use RuntimeException;

class UsersController implements UsersControllerInterface
{
    private AuthValidator $validator;

    public function __construct(?AuthValidator $validator = null)
    {
        $this->validator = $validator ?? new AuthValidator();
    }


    public function login(string $identificador, string $contrasena): User
    {
        $user = User::where('usuario', $identificador)
            ->orWhere('correo', $identificador)
            ->first();

        if (!$user || !$this->verificarContrasena($contrasena, (string)$user->contrasena)) {
            throw new RuntimeException('Credenciales incorrectas.', 401);
        }

        if ($user->estado !== 'activo') {
            throw new RuntimeException('El usuario se encuentra inactivo.', 403);
        }

        $user->token = bin2hex(random_bytes(16));
        $user->sesion_activa = true;
        $user->save();

        return $user;
    }

    public function logout(string $token): bool
    {
        $tokenLimpio = trim($token);
        if ($tokenLimpio === '') {
            throw new RuntimeException('Token no proporcionado.', 401);
        }

        $user = User::where('token', $tokenLimpio)
            ->where('sesion_activa', true)
            ->first();

        if (!$user) {
            throw new RuntimeException('Sesión inválida o ya cerrada.', 401);
        }

        $user->token = null;
        $user->sesion_activa = false;
        $user->save();

        return true;
    }

    public function validar_sesion(string $token): User
    {
        $tokenLimpio = trim($token);
        if ($tokenLimpio === '') {
            throw new RuntimeException('Token no proporcionado.', 401);
        }

        $user = User::where('token', $tokenLimpio)->first();
        if (!$user) {
            throw new RuntimeException('Token inválido o no existe.', 401);
        }

        if (!(bool)$user->sesion_activa) {
            throw new RuntimeException('La sesión no se encuentra activa.', 401);
        }

        if ($user->estado !== 'activo') {
            throw new RuntimeException('El usuario se encuentra inactivo.', 403);
        }

        return $user;
    }

    
    private function verificarContrasena(string $plana, string $almacenada): bool
    {
        if (password_get_info($almacenada)['algo'] !== null) {
            return password_verify($plana, $almacenada);
        }

        return hash_equals($almacenada, $plana);
    }
}
