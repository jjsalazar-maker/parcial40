<?php

namespace App\Validators;

use InvalidArgumentException;

class RutaValidator
{
    public function validarCreacion(array $data): array
    {
        $origen = $this->validarTextoObligatorio($data['ciudad_origen'] ?? null, 'ciudad_origen');
        $destino = $this->validarTextoObligatorio($data['ciudad_destino'] ?? null, 'ciudad_destino');
        $distancia = $this->validarDistancia($data['distancia'] ?? null);
        $tiempoEstimado = $this->validarTextoObligatorio($data['tiempo_estimado'] ?? null, 'tiempo_estimado');
        $observaciones = $this->normalizarObservaciones($data['observaciones'] ?? null);

        return [
            'ciudad_origen' => $origen,
            'ciudad_destino' => $destino,
            'distancia' => $distancia,
            'tiempo_estimado' => $tiempoEstimado,
            'observaciones' => $observaciones,
        ];
    }

    public function validarActualizacion(array $data): array
    {
        $limpios = [];

        if (array_key_exists('ciudad_origen', $data)) {
            $limpios['ciudad_origen'] = $this->validarTextoObligatorio($data['ciudad_origen'], 'ciudad_origen');
        }

        if (array_key_exists('ciudad_destino', $data)) {
            $limpios['ciudad_destino'] = $this->validarTextoObligatorio($data['ciudad_destino'], 'ciudad_destino');
        }

        if (array_key_exists('distancia', $data)) {
            $limpios['distancia'] = $this->validarDistancia($data['distancia']);
        }

        if (array_key_exists('tiempo_estimado', $data)) {
            $limpios['tiempo_estimado'] = $this->validarTextoObligatorio($data['tiempo_estimado'], 'tiempo_estimado');
        }

        if (array_key_exists('observaciones', $data)) {
            $limpios['observaciones'] = $this->normalizarObservaciones($data['observaciones']);
        }

        if ($limpios === []) {
            throw new InvalidArgumentException('No se enviaron campos válidos para actualizar.');
        }

        return $limpios;
    }

    public function validarDistancia(mixed $distancia): float
    {
        if ($distancia === null || $distancia === '' || !is_numeric($distancia)) {
            throw new InvalidArgumentException('El campo distancia es obligatorio y debe ser numérico.');
        }

        $valor = (float)$distancia;
        if ($valor <= 0) {
            throw new InvalidArgumentException('La distancia debe ser mayor a cero.');
        }

        return $valor;
    }

    private function validarTextoObligatorio(mixed $valor, string $campo): string
    {
        $texto = is_scalar($valor) ? trim((string)$valor) : '';
        if ($texto === '') {
            throw new InvalidArgumentException("El campo {$campo} es obligatorio.");
        }

        return $texto;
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
