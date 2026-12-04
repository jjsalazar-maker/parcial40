<?php

namespace App\Validators;

use DateTime;
use InvalidArgumentException;

class ViajeValidator
{
    public const ESTADOS_VALIDOS = [
        'programado',
        'en_transito',
        'retrasado',
        'finalizado',
        'cancelado',
    ];

    public const TIPOS_NOVEDAD = [
        'retraso',
        'incidente',
        'observacion',
        'cambio_operativo',
    ];

    public function validarIdPositivo(mixed $valor, string $campo): int
    {
        if (!is_numeric($valor) || (int)$valor <= 0 || (string)(int)$valor !== trim((string)$valor)) {
            throw new InvalidArgumentException("El campo {$campo} es obligatorio y debe ser un entero positivo.");
        }

        return (int)$valor;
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

    public function validarFecha(mixed $fecha = null): string
    {
        if ($fecha === null || (is_string($fecha) && trim($fecha) === '')) {
            return date('Y-m-d');
        }

        if (!is_string($fecha)) {
            throw new InvalidArgumentException('La fecha debe tener formato YYYY-MM-DD.');
        }

        $valor = trim($fecha);
        $dt = DateTime::createFromFormat('Y-m-d', $valor);
        if (!$dt || $dt->format('Y-m-d') !== $valor) {
            throw new InvalidArgumentException('La fecha debe tener formato YYYY-MM-DD.');
        }

        return $valor;
    }

    public function validarHora(mixed $hora = null): string
    {
        if ($hora === null || (is_string($hora) && trim($hora) === '')) {
            return date('H:i:s');
        }

        if (!is_string($hora)) {
            throw new InvalidArgumentException('La hora debe tener formato HH:MM o HH:MM:SS.');
        }

        $valor = trim($hora);
        foreach (['H:i:s', 'H:i'] as $formato) {
            $dt = DateTime::createFromFormat($formato, $valor);
            if ($dt && $dt->format($formato) === $valor) {
                return $dt->format('H:i:s');
            }
        }

        throw new InvalidArgumentException('La hora debe tener formato HH:MM o HH:MM:SS.');
    }

    public function validarNovedad(array $data): array
    {
        $novedad = isset($data['novedad']) ? trim((string)$data['novedad']) : '';
        if ($novedad === '') {
            throw new InvalidArgumentException('El campo novedad es obligatorio.');
        }

        $tipoPrefix = '';
        if (isset($data['tipo_novedad']) && trim((string)$data['tipo_novedad']) !== '') {
            $tipo = strtolower(trim((string)$data['tipo_novedad']));
            $tipo = strtr($tipo, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']);
            $tipo = str_replace([' ', '-'], '_', $tipo);

            if (!in_array($tipo, self::TIPOS_NOVEDAD, true)) {
                throw new InvalidArgumentException(
                    'tipo_novedad inválido. Valores permitidos: ' . implode(', ', self::TIPOS_NOVEDAD) . '.'
                );
            }

            $tipoPrefix = '[' . strtoupper($tipo) . '] ';
        }

        $estado = null;
        if (array_key_exists('estado', $data) && $data['estado'] !== null && trim((string)$data['estado']) !== '') {
            $estado = $this->validarEstado($data['estado']);
        }

        return [
            'fecha' => $this->validarFecha($data['fecha'] ?? null),
            'hora' => $this->validarHora($data['hora'] ?? null),
            'estado' => $estado,
            'novedad' => $tipoPrefix . $novedad,
        ];
    }

    public function normalizarTextoOpcional(mixed $valor, string $default): string
    {
        if ($valor === null) {
            return $default;
        }

        $texto = trim((string)$valor);
        return $texto === '' ? $default : $texto;
    }
}
