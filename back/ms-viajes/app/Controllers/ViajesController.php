<?php

namespace App\Controllers;

use App\Models\SeguimientoViaje;
use App\Validators\ViajeValidator;
use Illuminate\Database\Eloquent\Collection;
use RuntimeException;

class ViajesController implements ViajesControllerInterface
{
    private const DEFAULT_PROGRAMACIONES_URL = 'http://localhost/parcial40/back/ms-rutas/public/programaciones';
    private const DEFAULT_CONDUCTORES_URL = 'http://localhost/parcial40/back/ms-conductores/public/conductores';
    private const DEFAULT_VEHICULOS_URL = 'http://localhost/parcial40/back/ms-vehiculos/public/vehiculos';

    private ViajeValidator $validator;

    /** @var callable|null */
    private $programacionFetcher;

    /** @var callable|null */
    private $programacionEstadoUpdater;

    /** @var callable|null */
    private $recursoEstadoUpdater;

    public function __construct(
        ?ViajeValidator $validator = null,
        ?callable $programacionFetcher = null,
        ?callable $programacionEstadoUpdater = null,
        ?callable $recursoEstadoUpdater = null
    ) {
        $this->validator = $validator ?? new ViajeValidator();
        $this->programacionFetcher = $programacionFetcher;
        $this->programacionEstadoUpdater = $programacionEstadoUpdater;
        $this->recursoEstadoUpdater = $recursoEstadoUpdater;
    }

    public function get_seguimientos(array $filtros = []): Collection
    {
        $query = SeguimientoViaje::query();

        if (!empty($filtros['programacion_viaje_id'])) {
            $progId = $this->validator->validarIdPositivo($filtros['programacion_viaje_id'], 'programacion_viaje_id');
            $query->where('programacion_viaje_id', $progId);
        }

        if (!empty($filtros['estado'])) {
            $estadoValido = $this->validator->validarEstado($filtros['estado']);
            $query->where('estado', $estadoValido);
        }

        if (!empty($filtros['fecha'])) {
            $fechaValida = $this->validator->validarFecha($filtros['fecha']);
            $query->where('fecha', $fechaValida);
        }

        return $query->orderBy('id', 'asc')->get();
    }

    public function find_seguimiento(int $id): SeguimientoViaje
    {
        return SeguimientoViaje::findOrFail($id);
    }

    public function consultar_seguimiento(int $programacionId, string $token = ''): array
    {
        $idValido = $this->validator->validarIdPositivo($programacionId, 'programacion_viaje_id');
        $programacion = $this->obtenerProgramacion($idValido, $token);

        $historial = SeguimientoViaje::where('programacion_viaje_id', $idValido)
            ->orderBy('fecha', 'asc')
            ->orderBy('hora', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $novedades = $historial->filter(
            fn(SeguimientoViaje $item) => $item->novedad !== null && trim((string)$item->novedad) !== ''
        )->values();

        return [
            'programacion' => $programacion,
            'estado_actual' => $programacion['estado'] ?? null,
            'total_registros' => $historial->count(),
            'novedades' => $novedades->toArray(),
            'historial' => $historial->toArray(),
        ];
    }

    public function iniciar_viaje(int $programacionId, array $data = [], string $token = ''): array
    {
        $idValido = $this->validator->validarIdPositivo($programacionId, 'programacion_viaje_id');
        $programacion = $this->obtenerProgramacion($idValido, $token);
        $estadoActual = (string)($programacion['estado'] ?? '');

        if ($estadoActual !== 'programado') {
            throw new RuntimeException(
                "No se puede iniciar el viaje porque su estado actual es {$estadoActual}.",
                409
            );
        }

        $fecha = $this->validator->validarFecha($data['fecha'] ?? null);
        $hora = $this->validator->validarHora($data['hora'] ?? null);
        $novedad = $this->validator->normalizarTextoOpcional(
            $data['novedad'] ?? null,
            'Inicio de viaje'
        );

        $programacionActualizada = $this->actualizarEstadoProgramacion($idValido, 'en_transito', $token);
        $this->sincronizarRecursos($programacion, 'en_ruta', $token);

        $seguimiento = $this->crearRegistro($idValido, $fecha, $hora, 'en_transito', $novedad);

        return [
            'mensaje' => 'Viaje iniciado correctamente.',
            'programacion' => $programacionActualizada,
            'seguimiento' => $seguimiento->toArray(),
        ];
    }

    public function actualizar_estado(int $programacionId, array $data, string $token = ''): array
    {
        $idValido = $this->validator->validarIdPositivo($programacionId, 'programacion_viaje_id');
        $nuevoEstado = $this->validator->validarEstado($data['estado'] ?? null);

        $programacion = $this->obtenerProgramacion($idValido, $token);
        $estadoActual = (string)($programacion['estado'] ?? '');

        $this->validarTransicionEstado($estadoActual, $nuevoEstado);

        $fecha = $this->validator->validarFecha($data['fecha'] ?? null);
        $hora = $this->validator->validarHora($data['hora'] ?? null);
        $novedad = $this->validator->normalizarTextoOpcional(
            $data['novedad'] ?? null,
            "Cambio de estado a {$nuevoEstado}"
        );

        $programacionActualizada = $this->actualizarEstadoProgramacion($idValido, $nuevoEstado, $token);

        if (in_array($nuevoEstado, ['en_transito', 'retrasado'], true)) {
            $this->sincronizarRecursos($programacion, 'en_ruta', $token);
        } elseif (in_array($nuevoEstado, ['finalizado', 'cancelado'], true)) {
            $this->sincronizarRecursos($programacion, 'disponible', $token);
        }

        $seguimiento = $this->crearRegistro($idValido, $fecha, $hora, $nuevoEstado, $novedad);

        return [
            'mensaje' => 'Estado del viaje actualizado correctamente.',
            'programacion' => $programacionActualizada,
            'seguimiento' => $seguimiento->toArray(),
        ];
    }

    public function registrar_novedad(int $programacionId, array $data, string $token = ''): array
    {
        $idValido = $this->validator->validarIdPositivo($programacionId, 'programacion_viaje_id');
        $limpio = $this->validator->validarNovedad($data);

        $programacion = $this->obtenerProgramacion($idValido, $token);
        $estadoActual = (string)($programacion['estado'] ?? 'programado');
        $estadoRegistro = $limpio['estado'] ?? $estadoActual;

        if ($estadoRegistro !== $estadoActual) {
            $this->validarTransicionEstado($estadoActual, $estadoRegistro);
            $programacion = $this->actualizarEstadoProgramacion($idValido, $estadoRegistro, $token);

            if (in_array($estadoRegistro, ['en_transito', 'retrasado'], true)) {
                $this->sincronizarRecursos($programacion, 'en_ruta', $token);
            } elseif (in_array($estadoRegistro, ['finalizado', 'cancelado'], true)) {
                $this->sincronizarRecursos($programacion, 'disponible', $token);
            }
        }

        $seguimiento = $this->crearRegistro(
            $idValido,
            $limpio['fecha'],
            $limpio['hora'],
            $estadoRegistro,
            $limpio['novedad']
        );

        return [
            'mensaje' => 'Novedad registrada correctamente.',
            'programacion' => $programacion,
            'seguimiento' => $seguimiento->toArray(),
        ];
    }

    public function finalizar_viaje(int $programacionId, array $data = [], string $token = ''): array
    {
        $idValido = $this->validator->validarIdPositivo($programacionId, 'programacion_viaje_id');
        $programacion = $this->obtenerProgramacion($idValido, $token);
        $estadoActual = (string)($programacion['estado'] ?? '');

        if ($estadoActual === 'finalizado') {
            throw new RuntimeException('El viaje ya fue finalizado.', 409);
        }

        if (!in_array($estadoActual, ['en_transito', 'retrasado'], true)) {
            throw new RuntimeException(
                "No se puede finalizar un viaje que no ha sido iniciado (estado actual: {$estadoActual}).",
                409
            );
        }

        $fecha = $this->validator->validarFecha($data['fecha'] ?? null);
        $hora = $this->validator->validarHora($data['hora'] ?? null);
        $novedad = $this->validator->normalizarTextoOpcional(
            $data['novedad'] ?? null,
            'Viaje finalizado correctamente.'
        );

        $programacionActualizada = $this->actualizarEstadoProgramacion($idValido, 'finalizado', $token);
        $this->sincronizarRecursos($programacion, 'disponible', $token);

        $seguimiento = $this->crearRegistro($idValido, $fecha, $hora, 'finalizado', $novedad);

        return [
            'mensaje' => 'Viaje finalizado correctamente.',
            'programacion' => $programacionActualizada,
            'seguimiento' => $seguimiento->toArray(),
        ];
    }

    private function validarTransicionEstado(string $estadoActual, string $nuevoEstado): void {
        $transicionesPermitidas = [
            'programado' => [
                'en_transito',
                'cancelado',
            ],

            'en_transito' => [
                'retrasado',
                'finalizado',
                'cancelado',
            ],

            'retrasado' => [
                'en_transito',
                'finalizado',
                'cancelado',
            ],

            'finalizado' => [],
            'cancelado' => [],
        ];

        if (!array_key_exists($estadoActual, $transicionesPermitidas)) {
            throw new RuntimeException(
                'El estado actual de la programación no es válido.',
                409
            );
        }

        if (!in_array(
            $nuevoEstado,
            $transicionesPermitidas[$estadoActual],
            true
        )) {
            throw new RuntimeException(
                "No se permite cambiar el estado de {$estadoActual} a {$nuevoEstado}.",
                409
            );
        }
    }

    private function crearRegistro(
        int $programacionId,
        string $fecha,
        string $hora,
        string $estado,
        ?string $novedad
    ): SeguimientoViaje {
        $seguimiento = new SeguimientoViaje();
        $seguimiento->programacion_viaje_id = $programacionId;
        $seguimiento->fecha = $fecha;
        $seguimiento->hora = $hora;
        $seguimiento->estado = $estado;
        $seguimiento->novedad = $novedad;
        $seguimiento->save();

        return $seguimiento;
    }

    private function obtenerProgramacion(int $programacionId, string $token): array
    {
        if ($this->programacionFetcher !== null) {
            return ($this->programacionFetcher)($programacionId, $token);
        }

        $baseUrl = rtrim(getenv('MS_PROGRAMACIONES_URL') ?: self::DEFAULT_PROGRAMACIONES_URL, '/');
        return $this->enviarPeticionJson(
            'GET',
            "{$baseUrl}/{$programacionId}",
            null,
            $token,
            'La programación de viaje no existe.',
            'ms-rutas'
        );
    }

    private function actualizarEstadoProgramacion(int $programacionId, string $estado, string $token): array
    {
        if ($this->programacionEstadoUpdater !== null) {
            return ($this->programacionEstadoUpdater)($programacionId, $estado, $token);
        }

        $baseUrl = rtrim(getenv('MS_PROGRAMACIONES_URL') ?: self::DEFAULT_PROGRAMACIONES_URL, '/');
        return $this->enviarPeticionJson(
            'PATCH',
            "{$baseUrl}/{$programacionId}/estado",
            ['estado' => $estado],
            $token,
            'La programación de viaje no existe.',
            'ms-rutas'
        );
    }

private function sincronizarRecursos(array $programacion, string $nuevoEstado, string $token): void {
    if ($this->recursoEstadoUpdater !== null) {
        try {
            ($this->recursoEstadoUpdater)($programacion, $nuevoEstado, $token);
            return;
        } catch (RuntimeException $ex) {
            throw new RuntimeException(
                'No se pudieron sincronizar los recursos del viaje: ' . $ex->getMessage(),
                502,
                $ex
            );
        }
    }

    $errores = [];

    $recursos = [
        [
            'nombre' => 'conductor',
            'id' => $programacion['conductor_id'] ?? null,
            'url' => rtrim(
                getenv('MS_CONDUCTORES_URL') ?: self::DEFAULT_CONDUCTORES_URL,
                '/'
            ),
            'mensaje404' => 'Conductor no encontrado.',
        ],
        [
            'nombre' => 'vehículo',
            'id' => $programacion['vehiculo_id'] ?? null,
            'url' => rtrim(
                getenv('MS_VEHICULOS_URL') ?: self::DEFAULT_VEHICULOS_URL,
                '/'
            ),
            'mensaje404' => 'Vehículo no encontrado.',
        ],
    ];

    foreach ($recursos as $recurso) {
        if (empty($recurso['id'])) {
            $errores[] = "No se recibió el ID del {$recurso['nombre']}.";
            continue;
        }

        try {
            $this->enviarPeticionJson(
                'PATCH',
                "{$recurso['url']}/{$recurso['id']}/estado",
                ['estado' => $nuevoEstado],
                $token,
                $recurso['mensaje404'],
                $recurso['nombre']
            );
        } catch (RuntimeException $ex) {
            $errores[] = $recurso['nombre'] . ': ' . $ex->getMessage();
        }
    }

    if (!empty($errores)) {
        throw new RuntimeException(
            'No se pudo completar la sincronización: ' . implode(' | ', $errores),
            502
        );
    }
}

    private function enviarPeticionJson(
        string $method,
        string $url,
        ?array $body,
        string $token,
        string $mensaje404,
        string $servicio
    ): array {
        $ch = curl_init($url);
        if ($ch === false) {
            throw new RuntimeException("No se pudo inicializar comunicación con {$servicio}.", 503);
        }

        $headers = ['Accept: application/json'];
        if ($token !== '') {
            $headers[] = 'Authorization: Bearer ' . $token;
        }

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_TIMEOUT => 5,
        ];

        if ($body !== null) {
            $headers[] = 'Content-Type: application/json';
            $options[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_UNICODE);
        }

        $options[CURLOPT_HTTPHEADER] = $headers;
        curl_setopt_array($ch, $options);

        $rawBody = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($rawBody === false || $httpCode === 0) {
            throw new RuntimeException(
                "No se pudo conectar con {$servicio}: {$curlError}",
                503
            );
        }

        $data = json_decode($rawBody, true);
        if ($httpCode === 404) {
            throw new RuntimeException($mensaje404, 404);
        }

        if ($httpCode < 200 || $httpCode >= 300 || !is_array($data)) {
            $error = is_array($data) && isset($data['error'])
                ? $data['error']
                : "Error en {$servicio} (HTTP {$httpCode}).";
            $status = ($httpCode >= 400 && $httpCode < 600) ? $httpCode : 502;
            throw new RuntimeException($error, $status);
        }

        return $data;
    }
}
