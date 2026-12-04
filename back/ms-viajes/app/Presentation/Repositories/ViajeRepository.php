<?php

namespace App\Presentation\Repositories;

use App\Controllers\ViajesController;
use App\Controllers\ViajesControllerInterface;
use App\Validators\ViajeValidator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use RuntimeException;

class ViajeRepository
{
    private ViajesControllerInterface $controller;

    public function __construct(?ViajesControllerInterface $controller = null)
    {
        $this->controller = $controller ?? new ViajesController(new ViajeValidator());
    }

    public function allSeguimientos(Request $request, Response $response, array $args): Response
    {
        try {
            $filtros = $request->getQueryParams();
            $rows = $this->controller->get_seguimientos($filtros);
            return $this->jsonResponse($response, $rows->toArray(), 200);
        } catch (InvalidArgumentException $ex) {
            return $this->jsonResponse($response, ['error' => $ex->getMessage()], 400);
        }
    }

    public function findSeguimiento(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)($args['id'] ?? 0);
            $row = $this->controller->find_seguimiento($id);
            return $this->jsonResponse($response, $row->toArray(), 200);
        } catch (ModelNotFoundException $ex) {
            return $this->jsonResponse($response, ['error' => 'Registro de seguimiento no encontrado.'], 404);
        }
    }

    public function consultarSeguimiento(Request $request, Response $response, array $args): Response
    {
        try {
            $programacionId = (int)($args['programacion_id'] ?? 0);
            $token = (string)$request->getAttribute('auth_token', '');
            $resultado = $this->controller->consultar_seguimiento($programacionId, $token);
            return $this->jsonResponse($response, $resultado, 200);
        } catch (InvalidArgumentException $ex) {
            return $this->jsonResponse($response, ['error' => $ex->getMessage()], 400);
        } catch (RuntimeException $ex) {
            $status = $this->httpStatusFromException($ex, 404);
            return $this->jsonResponse($response, ['error' => $ex->getMessage()], $status);
        }
    }

    public function iniciar(Request $request, Response $response, array $args): Response
    {
        try {
            $programacionId = (int)($args['programacion_id'] ?? 0);
            $data = $this->parseOptionalJsonBody($request);
            $token = (string)$request->getAttribute('auth_token', '');
            $resultado = $this->controller->iniciar_viaje($programacionId, $data, $token);
            return $this->jsonResponse($response, $resultado, 200);
        } catch (InvalidArgumentException $ex) {
            return $this->jsonResponse($response, ['error' => $ex->getMessage()], 400);
        } catch (RuntimeException $ex) {
            $status = $this->httpStatusFromException($ex, 409);
            return $this->jsonResponse($response, ['error' => $ex->getMessage()], $status);
        }
    }

    public function actualizarEstado(Request $request, Response $response, array $args): Response
    {
        try {
            $programacionId = (int)($args['programacion_id'] ?? 0);
            $data = $this->parseJsonBody($request);
            $token = (string)$request->getAttribute('auth_token', '');
            $resultado = $this->controller->actualizar_estado($programacionId, $data, $token);
            return $this->jsonResponse($response, $resultado, 200);
        } catch (InvalidArgumentException $ex) {
            return $this->jsonResponse($response, ['error' => $ex->getMessage()], 400);
        } catch (RuntimeException $ex) {
            $status = $this->httpStatusFromException($ex, 409);
            return $this->jsonResponse($response, ['error' => $ex->getMessage()], $status);
        }
    }

    public function registrarNovedad(Request $request, Response $response, array $args): Response
    {
        try {
            $programacionId = (int)($args['programacion_id'] ?? 0);
            $data = $this->parseJsonBody($request);
            $token = (string)$request->getAttribute('auth_token', '');
            $resultado = $this->controller->registrar_novedad($programacionId, $data, $token);
            return $this->jsonResponse($response, $resultado, 201);
        } catch (InvalidArgumentException $ex) {
            return $this->jsonResponse($response, ['error' => $ex->getMessage()], 400);
        } catch (RuntimeException $ex) {
            $status = $this->httpStatusFromException($ex, 409);
            return $this->jsonResponse($response, ['error' => $ex->getMessage()], $status);
        }
    }

    public function finalizar(Request $request, Response $response, array $args): Response
    {
        try {
            $programacionId = (int)($args['programacion_id'] ?? 0);
            $data = $this->parseOptionalJsonBody($request);
            $token = (string)$request->getAttribute('auth_token', '');
            $resultado = $this->controller->finalizar_viaje($programacionId, $data, $token);
            return $this->jsonResponse($response, $resultado, 200);
        } catch (InvalidArgumentException $ex) {
            return $this->jsonResponse($response, ['error' => $ex->getMessage()], 400);
        } catch (RuntimeException $ex) {
            $status = $this->httpStatusFromException($ex, 409);
            return $this->jsonResponse($response, ['error' => $ex->getMessage()], $status);
        }
    }

    private function parseJsonBody(Request $request): array
    {
        $body = $request->getBody()->getContents();
        if (trim($body) === '') {
            throw new InvalidArgumentException('El cuerpo de la petición JSON no puede estar vacío.');
        }

        $data = json_decode($body, true);
        if (!is_array($data)) {
            throw new InvalidArgumentException('JSON inválido en el cuerpo de la petición.');
        }

        return $data;
    }

    private function parseOptionalJsonBody(Request $request): array
    {
        $body = $request->getBody()->getContents();
        if (trim($body) === '') {
            return [];
        }

        $data = json_decode($body, true);
        if (!is_array($data)) {
            throw new InvalidArgumentException('JSON inválido en el cuerpo de la petición.');
        }

        return $data;
    }

    private function httpStatusFromException(RuntimeException $ex, int $default): int
    {
        $code = $ex->getCode();
        return ($code >= 400 && $code < 600) ? $code : $default;
    }

    private function jsonResponse(Response $response, mixed $payload, int $status = 200): Response
    {
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE));
        return $response
            ->withStatus($status)
            ->withHeader('Content-Type', 'application/json');
    }
}
