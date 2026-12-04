<?php

namespace App\Controllers;

use App\Models\ProgramacionViaje;
use Illuminate\Database\Eloquent\Collection;

interface ProgramacionesControllerInterface
{
    public function get_programaciones(array $filtros = []): Collection;

    public function find_programacion(int $id): ProgramacionViaje;

    public function get_by_conductor(int $conductorId): Collection;

    public function get_by_vehiculo(int $vehiculoId): Collection;

    public function get_by_estado(string $estado): Collection;

    public function get_by_fecha(string $fecha): Collection;

    public function create_programacion(array $data, string $token = ''): ProgramacionViaje;

    public function update_programacion(int $id, array $data, string $token = ''): ProgramacionViaje;

    public function change_estado(int $id, string $estado): ProgramacionViaje;

    public function delete_programacion(int $id): ProgramacionViaje;
}
