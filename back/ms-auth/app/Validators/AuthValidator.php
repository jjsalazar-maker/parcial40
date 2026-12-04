<?php

namespace App\Validators;

use InvalidArgumentException;
use Psr\Http\Message\ServerRequestInterface as Request;

class AuthValidator
{
    public const ROLES_VALIDOS = [
        'administrador',
        'logistica',
        'operador',
    ];

    public const ESTADOS_VALIDOS = [
        'activo',
        'inactivo',
    ];

    public function validarLogin(array $data): array
    {
        $identificador = $this->extraerPrimerCampo($data, [
            'identificador',
            'usuario',
            'correo',
            'username',
            'email',
        ]);6

        if ($identificador === '') {
            throw new InvalidArgumentException('Debe ingresar un usuario o correo.');
        }

        $contrasena = $this->extraerPrimerCampo($data, [
            'contrasena',
            'contraseña',
            'password',
        ], false);

        if (trim($contrasena) === '') {
            throw new InvalidArgumentException('Debe ingresar la contraseña.');
        }

        return [
            'identificador' => $identificador,
            'contrasena' => $contrasena,
        ];
    }

    

    public function extraerToken(Request $request, ?array $bodyData = null): string
    {
        $authHeader = $request->getHeaderLine('Authorization');

        if ($authHeader === '') {
            $serverParams = $request->getServerParams();
            $authHeader = $serverParams['HTTP_AUTHORIZATION']
                ?? $serverParams['REDIRECT_HTTP_AUTHORIZATION']
                ?? '';
        }

        if ($authHeader !== '') {
            if (preg_match('/^\s*Bearer\s+(.+)$/i', $authHeader, $matches)) {
                return trim($matches[1]);
            }
            return trim($authHeader);
        }

        $xToken = trim($request->getHeaderLine('X-Auth-Token'));
        if ($xToken !== '') {
            return $xToken;
        }

        if (is_array($bodyData) && isset($bodyData['token']) && is_string($bodyData['token'])) {
            return trim($bodyData['token']);
        }

        return '';
    }

    private function extraerPrimerCampo(array $data, array $claves, bool $trim = true): string
    {
        foreach ($claves as $clave) {
            if (array_key_exists($clave, $data) && $data[$clave] !== null) {
                $valor = (string)$data[$clave];
                return $trim ? trim($valor) : $valor;
            }
        }

        return '';
    }
}
