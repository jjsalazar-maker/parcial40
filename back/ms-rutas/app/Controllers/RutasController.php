<?php

namespace App\Controllers;

use App\Models\Ruta;
use App\Validators\RutaValidator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;
use RuntimeException;

class RutasController implements RutasControllerInterface
{
    private RutaValidator $validator;

    public function __construct(?RutaValidator $validator = null)
    {
        $this->validator = $validator ?? new RutaValidator();
    }

    public function get_rutas(array $filtros = []): Collection
    {
        $query = Ruta::query();
        $this->aplicarFiltrosCiudad($query, $filtros);

        return $query->orderBy('id', 'asc')->get();
    }

    public function find_ruta(int $id): Ruta
    {
        return Ruta::findOrFail($id);
    }

    public function search_by_ciudad(string $ciudad): Collection
    {
        $texto = trim($ciudad);
        if ($texto === '') {
            throw new InvalidArgumentException('Debe proporcionar una ciudad para buscar.');
        }

        $busqueda = '%' . mb_strtolower($texto) . '%';

        return Ruta::whereRaw('LOWER(ciudad_origen) LIKE ?', [$busqueda])
            ->orWhereRaw('LOWER(ciudad_destino) LIKE ?', [$busqueda])
            ->orderBy('id', 'asc')
            ->get();
    }

    public function get_tiempos_estimados(array $filtros = []): Collection
    {
        $query = Ruta::select([
            'id',
            'ciudad_origen',
            'ciudad_destino',
            'distancia',
            'tiempo_estimado',
        ]);

        $this->aplicarFiltrosCiudad($query, $filtros);

        return $query->orderBy('id', 'asc')->get();
    }

    public function find_tiempo_estimado(int $id): array
    {
        $ruta = Ruta::findOrFail($id);

        return [
            'id' => $ruta->id,
            'ciudad_origen' => $ruta->ciudad_origen,
            'ciudad_destino' => $ruta->ciudad_destino,
            'distancia' => $ruta->distancia,
            'tiempo_estimado' => $ruta->tiempo_estimado,
        ];
    }

    public function create_ruta(array $data): Ruta
    {
        $limpios = $this->validator->validarCreacion($data);
        $this->asegurarRutaUnica($limpios['ciudad_origen'], $limpios['ciudad_destino']);

        $ruta = new Ruta();
        $ruta->ciudad_origen = $limpios['ciudad_origen'];
        $ruta->ciudad_destino = $limpios['ciudad_destino'];
        $ruta->distancia = $limpios['distancia'];
        $ruta->tiempo_estimado = $limpios['tiempo_estimado'];
        $ruta->observaciones = $limpios['observaciones'];
        $ruta->save();

        return $ruta;
    }

    public function update_ruta(int $id, array $data): Ruta
    {
        $ruta = Ruta::findOrFail($id);
        $limpios = $this->validator->validarActualizacion($data);

        $nuevoOrigen = $limpios['ciudad_origen'] ?? $ruta->ciudad_origen;
        $nuevoDestino = $limpios['ciudad_destino'] ?? $ruta->ciudad_destino;
        if (isset($limpios['ciudad_origen']) || isset($limpios['ciudad_destino'])) {
            $this->asegurarRutaUnica($nuevoOrigen, $nuevoDestino, $id);
        }

        foreach ($limpios as $campo => $valor) {
            $ruta->{$campo} = $valor;
        }
        $ruta->save();

        return $ruta;
    }

    public function delete_ruta(int $id): Ruta
    {
        $ruta = Ruta::findOrFail($id);
        $ruta->delete();

        return $ruta;
    }

    private function aplicarFiltrosCiudad(Builder $query, array $filtros): void
    {
        if (!empty($filtros['ciudad'])) {
            $busqueda = '%' . mb_strtolower(trim((string)$filtros['ciudad'])) . '%';
            $query->where(function (Builder $sub) use ($busqueda) {
                $sub->whereRaw('LOWER(ciudad_origen) LIKE ?', [$busqueda])
                    ->orWhereRaw('LOWER(ciudad_destino) LIKE ?', [$busqueda]);
            });
        }

        $origen = $filtros['ciudad_origen'] ?? $filtros['origen'] ?? null;
        if (!empty($origen)) {
            $busquedaOrigen = '%' . mb_strtolower(trim((string)$origen)) . '%';
            $query->whereRaw('LOWER(ciudad_origen) LIKE ?', [$busquedaOrigen]);
        }

        $destino = $filtros['ciudad_destino'] ?? $filtros['destino'] ?? null;
        if (!empty($destino)) {
            $busquedaDestino = '%' . mb_strtolower(trim((string)$destino)) . '%';
            $query->whereRaw('LOWER(ciudad_destino) LIKE ?', [$busquedaDestino]);
        }
    }

    private function asegurarRutaUnica(string $origen, string $destino, ?int $excludeId = null): void
    {
        $query = Ruta::whereRaw('LOWER(TRIM(ciudad_origen)) = ?', [mb_strtolower(trim($origen))])
            ->whereRaw('LOWER(TRIM(ciudad_destino)) = ?', [mb_strtolower(trim($destino))]);

        if ($excludeId !== null) {
            $query->where('id', '!=', $excludeId);
        }

        if ($query->exists()) {
            throw new RuntimeException(
                'Ya existe una ruta registrada con esa ciudad de origen y destino.',
                409
            );
        }
    }
}
