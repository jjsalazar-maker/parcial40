<?php

namespace App\Controllers;

use App\Models\Ruta;
use Illuminate\Database\Eloquent\Collection;

interface RutasControllerInterface
{
    public function get_rutas(array $filtros = []): Collection;

    public function find_ruta(int $id): Ruta;

    public function search_by_ciudad(string $ciudad): Collection;

    public function get_tiempos_estimados(array $filtros = []): Collection;

    public function find_tiempo_estimado(int $id): array;

    public function create_ruta(array $data): Ruta;

    public function update_ruta(int $id, array $data): Ruta;

    public function delete_ruta(int $id): Ruta;
}
