<?php

namespace App\Controllers;

use App\Models\ProgramacionViaje;
use App\Models\Ruta;
use App\Validators\ProgramacionValidator;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;
use RuntimeException;

class ProgramacionesController implements ProgramacionesControllerInterface
{
    private const DEFAULT_CONDUCTORES_URL = 'http://localhost/parcial40/back/ms-conductores/public/conductores';
    private const DEFAULT_VEHICULOS_URL = 'http://localhost/parcial40/back/ms-vehiculos/public/vehiculos';
    private const ESTADOS_ACTIVOS = ['programado', 'en_transito', 'retrasado'];

    private ProgramacionValidator $validator;

    /** @var callable|null */
    private $conductorFetcher;

    /** @var callable|null */
    private $vehiculoFetcher;

    public function __construct(
        ?ProgramacionValidator $validator = null,
        ?callable $conductorFetcher = null,
        ?callable $vehiculoFetcher = null
    ) {
        $this->validator = $validator ?? new ProgramacionValidator();
        $this->conductorFetcher = $conductorFetcher;
        $this->vehiculoFetcher = $vehiculoFetcher;
    }

    public function get_programaciones(array $filtros = []): Collection
    {
        $query = ProgramacionViaje::with('ruta');

        if (!empty($filtros['conductor_id'])) {
            $conductorId = $this->validator->validarIdPositivo($filtros['conductor_id'], 'conductor_id');
            $query->where('conductor_id', $conductorId);
        }

        if (!empty($filtros['vehiculo_id'])) {
            $vehiculoId = $this->validator->validarIdPositivo($filtros['vehiculo_id'], 'vehiculo_id');
            $query->where('vehiculo_id', $vehiculoId);
        }

        if (!empty($filtros['ruta_id'])) {
            $rutaId = $this->validator->validarIdPositivo($filtros['ruta_id'], 'ruta_id');
            $query->where('ruta_id', $rutaId);
        }

        if (!empty($filtros['estado'])) {
            $estadoValido = $this->validator->validarEstado($filtros['estado']);
            $query->where('estado', $estadoValido);
        }

        $fecha = $filtros['fecha_salida'] ?? $filtros['fecha'] ?? null;
        if (!empty($fecha)) {
            $fechaValida = $this->validator->validarFecha($fecha, 'fecha');
            $query->where('fecha_salida', $fechaValida);
        }

        return $query->orderBy('id', 'asc')->get();
    }

    public function find_programacion(int $id): ProgramacionViaje
    {
        return ProgramacionViaje::with('ruta')->findOrFail($id);
    }

    public function get_by_conductor(int $conductorId): Collection
    {
        $idValido = $this->validator->validarIdPositivo($conductorId, 'conductor_id');

        return ProgramacionViaje::with('ruta')
            ->where('conductor_id', $idValido)
            ->orderBy('id', 'asc')
            ->get();
    }

    public function get_by_vehiculo(int $vehiculoId): Collection
    {
        $idValido = $this->validator->validarIdPositivo($vehiculoId, 'vehiculo_id');

        return ProgramacionViaje::with('ruta')
            ->where('vehiculo_id', $idValido)
            ->orderBy('id', 'asc')
            ->get();
    }

    public function get_by_estado(string $estado): Collection
    {
        $estadoValido = $this->validator->validarEstado($estado);

        return ProgramacionViaje::with('ruta')
            ->where('estado', $estadoValido)
            ->orderBy('id', 'asc')
            ->get();
    }

    public function get_by_fecha(string $fecha): Collection
    {
        $fechaValida = $this->validator->validarFecha($fecha, 'fecha');

        return ProgramacionViaje::with('ruta')
            ->where('fecha_salida', $fechaValida)
            ->orderBy('hora_salida', 'asc')
            ->get();
    }

    public function create_programacion(array $data, string $token = ''): ProgramacionViaje
    {
        $limpios = $this->validator->validarCreacion($data);

        $this->validarRutaExiste($limpios['ruta_id']);
        $this->validarConductorDisponible($limpios['conductor_id'], $limpios['fecha_salida'], $token);
        $this->validarVehiculoDisponible($limpios['vehiculo_id'], $limpios['fecha_salida'], $token);

        $programacion = new ProgramacionViaje();
        $programacion->conductor_id = $limpios['conductor_id'];
        $programacion->vehiculo_id = $limpios['vehiculo_id'];
        $programacion->ruta_id = $limpios['ruta_id'];
        $programacion->fecha_salida = $limpios['fecha_salida'];
        $programacion->hora_salida = $limpios['hora_salida'];
        $programacion->fecha_estimada_llegada = $limpios['fecha_estimada_llegada'];
        $programacion->observaciones = $limpios['observaciones'];
        $programacion->estado = $limpios['estado'];
        $programacion->save();

        return $programacion->load('ruta');
    }

    public function update_programacion(int $id, array $data, string $token = ''): ProgramacionViaje
    {
        $programacion = ProgramacionViaje::findOrFail($id);

        if (in_array($programacion->estado, ['finalizado', 'cancelado'], true)) {
            throw new RuntimeException(
                "No se puede reprogramar un viaje en estado '{$programacion->estado}'.",
                409
            );
        }

        $limpios = $this->validator->validarReprogramacion($data);

        $nuevaFechaSalida = $limpios['fecha_salida'] ?? $programacion->fecha_salida;
        $nuevaFechaLlegada = $limpios['fecha_estimada_llegada'] ?? $programacion->fecha_estimada_llegada;

        if ($nuevaFechaLlegada < $nuevaFechaSalida) {
            throw new InvalidArgumentException('La fecha_estimada_llegada no puede ser anterior a la fecha_salida.');
        }

        $nuevoRutaId = $limpios['ruta_id'] ?? $programacion->ruta_id;
        if (isset($limpios['ruta_id'])) {
            $this->validarRutaExiste($nuevoRutaId);
        }

        $nuevoConductorId = $limpios['conductor_id'] ?? $programacion->conductor_id;
        if (isset($limpios['conductor_id']) || isset($limpios['fecha_salida'])) {
            $this->validarConductorDisponible($nuevoConductorId, $nuevaFechaSalida, $token, $id);
        }

        $nuevoVehiculoId = $limpios['vehiculo_id'] ?? $programacion->vehiculo_id;
        if (isset($limpios['vehiculo_id']) || isset($limpios['fecha_salida'])) {
            $this->validarVehiculoDisponible($nuevoVehiculoId, $nuevaFechaSalida, $token, $id);
        }

        foreach ($limpios as $campo => $valor) {
            $programacion->{$campo} = $valor;
        }
        $programacion->save();

        return $programacion->load('ruta');
    }

public function change_estado(int $id, string $estado): ProgramacionViaje
{
    $programacion = ProgramacionViaje::findOrFail($id);

    $estadoActual = $programacion->estado;
    $nuevoEstado = $this->validator->validarEstado($estado);

    $transicionesPermitidas = [
        'programado' => ['en_transito', 'cancelado'],
        'en_transito' => ['retrasado', 'finalizado', 'cancelado'],
        'retrasado' => ['en_transito', 'finalizado', 'cancelado'],
        'finalizado' => [],
        'cancelado' => [],
    ];

    if (!isset($transicionesPermitidas[$estadoActual])) {
        throw new RuntimeException('El estado actual no es válido.', 409);
    }

    if (!in_array($nuevoEstado, $transicionesPermitidas[$estadoActual], true)) {
        throw new RuntimeException(
            "No se permite cambiar el estado de {$estadoActual} a {$nuevoEstado}.",
            409
        );
    }

    $programacion->estado = $nuevoEstado;
    $programacion->save();

    return $programacion->load('ruta');
}

    public function delete_programacion(int $id): ProgramacionViaje
    {
        $programacion = ProgramacionViaje::findOrFail($id);
        $programacion->delete();

        return $programacion;
    }

    private function validarRutaExiste(int $rutaId): void
    {
        if (!Ruta::where('id', $rutaId)->exists()) {
            throw new RuntimeException('La ruta especificada no existe.', 404);
        }
    }

    private function validarConductorDisponible(
        int $conductorId,
        string $fechaSalida,
        string $token,
        ?int $excludeProgramacionId = null
    ): void {
        $conductor = $this->obtenerConductor($conductorId, $token);
        $estado = $conductor['estado'] ?? '';

        if ($estado === 'inactivo') {
            throw new RuntimeException('No se puede asignar un conductor inactivo.', 409);
        }

        if ($estado !== 'disponible') {
            throw new RuntimeException(
                "El conductor no está disponible para asignar (estado actual: {$estado}).",
                409
            );
        }

        $conflicto = ProgramacionViaje::where('conductor_id', $conductorId)
            ->where('fecha_salida', $fechaSalida)
            ->whereIn('estado', self::ESTADOS_ACTIVOS);

        if ($excludeProgramacionId !== null) {
            $conflicto->where('id', '!=', $excludeProgramacionId);
        }

        if ($conflicto->exists()) {
            throw new RuntimeException(
                'El conductor ya tiene una programación activa para esa fecha de salida.',
                409
            );
        }
    }

    private function validarVehiculoDisponible(
        int $vehiculoId,
        string $fechaSalida,
        string $token,
        ?int $excludeProgramacionId = null
    ): void {
        $vehiculo = $this->obtenerVehiculo($vehiculoId, $token);
        $estado = $vehiculo['estado'] ?? '';

        if ($estado === 'mantenimiento') {
            throw new RuntimeException('No se puede asignar un vehículo en mantenimiento.', 409);
        }

        if ($estado === 'inactivo') {
            throw new RuntimeException('No se puede asignar un vehículo inactivo.', 409);
        }

        if ($estado !== 'disponible') {
            throw new RuntimeException(
                "El vehículo no está disponible para asignar (estado actual: {$estado}).",
                409
            );
        }

        $conflicto = ProgramacionViaje::where('vehiculo_id', $vehiculoId)
            ->where('fecha_salida', $fechaSalida)
            ->whereIn('estado', self::ESTADOS_ACTIVOS);

        if ($excludeProgramacionId !== null) {
            $conflicto->where('id', '!=', $excludeProgramacionId);
        }

        if ($conflicto->exists()) {
            throw new RuntimeException(
                'El vehículo ya tiene una programación activa para esa fecha de salida.',
                409
            );
        }
    }

    private function obtenerConductor(int $conductorId, string $token): array
    {
        if ($this->conductorFetcher !== null) {
            return ($this->conductorFetcher)($conductorId, $token);
        }

        $baseUrl = rtrim(getenv('MS_CONDUCTORES_URL') ?: self::DEFAULT_CONDUCTORES_URL, '/');
        return $this->consultarRecursoRemoto(
            "{$baseUrl}/{$conductorId}",
            $token,
            'El conductor especificado no existe.',
            'ms-conductores'
        );
    }

    private function obtenerVehiculo(int $vehiculoId, string $token): array
    {
        if ($this->vehiculoFetcher !== null) {
            return ($this->vehiculoFetcher)($vehiculoId, $token);
        }

        $baseUrl = rtrim(getenv('MS_VEHICULOS_URL') ?: self::DEFAULT_VEHICULOS_URL, '/');
        return $this->consultarRecursoRemoto(
            "{$baseUrl}/{$vehiculoId}",
            $token,
            'El vehículo especificado no existe.',
            'ms-vehiculos'
        );
    }

    private function consultarRecursoRemoto(
        string $url,
        string $token,
        string $mensaje404,
        string $servicio
    ): array {
        $ch = curl_init($url);
        if ($ch === false) {
            throw new RuntimeException("No se pudo inicializar consulta a {$servicio}.", 503);
        }

        $headers = ['Accept: application/json'];
        if ($token !== '') {
            $headers[] = 'Authorization: Bearer ' . $token;
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPGET => true,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_HTTPHEADER => $headers,
        ]);

        $rawBody = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($rawBody === false || $httpCode === 0) {
            throw new RuntimeException(
                "No se pudo conectar con {$servicio} para validar disponibilidad: {$curlError}",
                503
            );
        }

        $data = json_decode($rawBody, true);
        if ($httpCode === 404) {
            throw new RuntimeException($mensaje404, 404);
        }

        if ($httpCode !== 200 || !is_array($data)) {
            $error = is_array($data) && isset($data['error'])
                ? $data['error']
                : "Error al consultar {$servicio} (HTTP {$httpCode}).";
            $status = ($httpCode >= 400 && $httpCode < 600) ? $httpCode : 502;
            throw new RuntimeException($error, $status);
        }

        return $data;
    }
}
