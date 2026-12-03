<?php

namespace App\Controllers;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface UsersControllerInterface
{
    public function login(string $identificador, string $contrasena): User;

    public function logout(string $token): bool;

    public function validar_sesion(string $token): User;

}
