<?php

namespace App\Validators;

use DateTime;
use InvalidArgumentException;

class ProgramacionValidator
{
    public const ESTADOS_VALIDOS = [
        'programado',
        'en_transito',
        'retrasado',
        'finalizado',
        'cancelado',
    ];

    public function validarCreacion(array $data): array
    {
        $conductorId = $this->validarIdPositivo($data['conductor_id'] ?? null, 'conductor_id');
        $vehiculoId = $this->validarIdPositivo($data['vehiculo_id'] ?? null, 'vehiculo_id');
        $rutaId = $this->validarIdPositivo($data['ruta_id'] ?? null, 'ruta_id');
        $fechaSalida = $this->validarFecha($data['fecha_salida'] ?? null, 'fecha_salida');
        $horaSalida = $this->validarHora($data['hora_salida'] ?? null);
        $fechaLlegada = $this->validarFecha($data['fecha_estimada_llegada'] ?? null, 'fecha_estimada_llegada');

        if ($fechaLlegada < $fechaSalida) {
            throw new InvalidArgumentException('La fecha_estimada_llegada no puede ser anterior a la fecha_salida.');
        }

        $observaciones = $this->normalizarObservaciones($data['observaciones'] ?? null);
        $estado = array_key_exists('estado', $data) && trim((string)$data['estado']) !== ''
            ? $this->validarEstado($data['estado'])
            : 'programado';

        return [
            'conductor_id' => $conductorId,
            'vehiculo_id' => $vehiculoId,
            'ruta_id' => $rutaId,
            'fecha_salida' => $fechaSalida,
            'hora_salida' => $horaSalida,
            'fecha_estimada_llegada' => $fechaLlegada,
            'observaciones' => $observaciones,
            'estado' => $estado,
        ];
    }

    public function validarReprogramacion(array $data): array
    {
        $limpios = [];

        if (array_key_exists('conductor_id', $data)) {
            $limpios['conductor_id'] = $this->validarIdPositivo($data['conductor_id'], 'conductor_id');
        }

        if (array_key_exists('vehiculo_id', $data)) {
            $limpios['vehiculo_id'] = $this->validarIdPositivo($data['vehiculo_id'], 'vehiculo_id');
        }

        if (array_key_exists('ruta_id', $data)) {
            $limpios['ruta_id'] = $this->validarIdPositivo($data['ruta_id'], 'ruta_id');
        }

        if (array_key_exists('fecha_salida', $data)) {
            $limpios['fecha_salida'] = $this->validarFecha($data['fecha_salida'], 'fecha_salida');
        }

        if (array_key_exists('hora_salida', $data)) {
            $limpios['hora_salida'] = $this->validarHora($data['hora_salida']);
        }

        if (array_key_exists('fecha_estimada_llegada', $data)) {
            $limpios['fecha_estimada_llegada'] = $this->validarFecha($data['fecha_estimada_llegada'], 'fecha_estimada_llegada');
        }

        if (array_key_exists('observaciones', $data)) {
            $limpios['observaciones'] = $this->normalizarObservaciones($data['observaciones']);
        }

        if ($limpios === []) {
            throw new InvalidArgumentException('No se enviaron campos válidos para reprogramar el viaje.');
        }

        return $limpios;
    }

    public function validarIdPositivo(mixed $valor, string $campo): int
    {
        if (!is_numeric($valor) || (int)$valor <= 0 || (string)(int)$valor !== trim((string)$valor)) {
            throw new InvalidArgumentException("El campo {$campo} es obligatorio y debe ser un entero positivo.");
        }

        return (int)$valor;
    }

    public function validarFecha(mixed $fecha, string $campo = 'fecha'): string
    {
        if (!is_string($fecha) || trim($fecha) === '') {
            throw new InvalidArgumentException("El campo {$campo} es obligatorio (YYYY-MM-DD).");
        }

        $valor = trim($fecha);
        $dt = DateTime::createFromFormat('Y-m-d', $valor);
        if (!$dt || $dt->format('Y-m-d') !== $valor) {
            throw new InvalidArgumentException("El campo {$campo} debe tener formato YYYY-MM-DD.");
        }

        return $valor;
    }

    public function validarHora(mixed $hora): string
    {
        if (!is_string($hora) || trim($hora) === '') {
            throw new InvalidArgumentException('El campo hora_salida es obligatorio (HH:MM o HH:MM:SS).');
        }

        $valor = trim($hora);
        foreach (['H:i:s', 'H:i'] as $formato) {
            $dt = DateTime::createFromFormat($formato, $valor);
            if ($dt && $dt->format($formato) === $valor) {
                return $dt->format('H:i:s');
            }
        }

        throw new InvalidArgumentException('El campo hora_salida debe tener formato HH:MM o HH:MM:SS.');
    }

    public function validarEstado(mixed $estado): string
    {
        if (!is_string($estado) || trim($estado) === '') {
            throw new InvalidArgumentException(
                'El estado es obligatorio. Valores permitidos: ' . implode(', ', self::ESTADOS_VALIDOS) . '.'
            );
        }

        $normalizado = strtolower(trim($estado));
        $normalizado = strtr($normalizado, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']);
        $normalizado = str_replace([' ', '-'], '_', $normalizado);

        if (!in_array($normalizado, self::ESTADOS_VALIDOS, true)) {
            throw new InvalidArgumentException(
                'Estado inválido. Valores permitidos: ' . implode(', ', self::ESTADOS_VALIDOS) . '.'
            );
        }

        return $normalizado;
    }

    private function normalizarObservaciones(mixed $observaciones): ?string
    {
        if ($observaciones === null) {
            return null;
        }

        $texto = trim((string)$observaciones);
        return $texto === '' ? null : $texto;
    }
}
