<?php

namespace App\Controllers;

use App\Models\SeguimientoViaje;
use Illuminate\Database\Eloquent\Collection;

interface ViajesControllerInterface
{
    public function get_seguimientos(array $filtros = []): Collection;

    public function find_seguimiento(int $id): SeguimientoViaje;

    public function consultar_seguimiento(int $programacionId, string $token = ''): array;

    public function iniciar_viaje(int $programacionId, array $data = [], string $token = ''): array;

    public function actualizar_estado(int $programacionId, array $data, string $token = ''): array;

    public function registrar_novedad(int $programacionId, array $data, string $token = ''): array;

    public function finalizar_viaje(int $programacionId, array $data = [], string $token = ''): array;
}
