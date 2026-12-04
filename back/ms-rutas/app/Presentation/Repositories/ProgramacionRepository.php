<?php

namespace App\Presentation\Repositories;

use App\Controllers\ProgramacionesController;
use App\Controllers\ProgramacionesControllerInterface;
use App\Validators\ProgramacionValidator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use RuntimeException;

class ProgramacionRepository
{
    private ProgramacionesControllerInterface $controller;

    public function __construct(?ProgramacionesControllerInterface $controller = null)
    {
        $this->controller = $controller ?? new ProgramacionesController(new ProgramacionValidator());
    }

    public function all(Request $request, Response $response, array $args): Response
    {
        try {
            $filtros = $request->getQueryParams();
            $rows = $this->controller->get_programaciones($filtros);
            return $this->jsonResponse($response, $rows->toArray(), 200);
        } catch (InvalidArgumentException $ex) {
            return $this->jsonResponse($response, ['error' => $ex->getMessage()], 400);
        }
    }

    public function find(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)($args['id'] ?? 0);
            $row = $this->controller->find_programacion($id);
            return $this->jsonResponse($response, $row->toArray(), 200);
        } catch (ModelNotFoundException $ex) {
            return $this->jsonResponse($response, ['error' => 'Programación de viaje no encontrada.'], 404);
        }
    }

    public function byConductor(Request $request, Response $response, array $args): Response
    {
        try {
            $conductorId = (int)($args['conductor_id'] ?? 0);
            $rows = $this->controller->get_by_conductor($conductorId);
            return $this->jsonResponse($response, $rows->toArray(), 200);
        } catch (InvalidArgumentException $ex) {
            return $this->jsonResponse($response, ['error' => $ex->getMessage()], 400);
        }
    }

    public function byVehiculo(Request $request, Response $response, array $args): Response
    {
        try {
            $vehiculoId = (int)($args['vehiculo_id'] ?? 0);
            $rows = $this->controller->get_by_vehiculo($vehiculoId);
            return $this->jsonResponse($response, $rows->toArray(), 200);
        } catch (InvalidArgumentException $ex) {
            return $this->jsonResponse($response, ['error' => $ex->getMessage()], 400);
        }
    }

    public function byEstado(Request $request, Response $response, array $args): Response
    {
        try {
            $estado = (string)($args['estado'] ?? '');
            $rows = $this->controller->get_by_estado($estado);
            return $this->jsonResponse($response, $rows->toArray(), 200);
        } catch (InvalidArgumentException $ex) {
            return $this->jsonResponse($response, ['error' => $ex->getMessage()], 400);
        }
    }

    public function byFecha(Request $request, Response $response, array $args): Response
    {
        try {
            $fecha = (string)($args['fecha'] ?? '');
            $rows = $this->controller->get_by_fecha($fecha);
            return $this->jsonResponse($response, $rows->toArray(), 200);
        } catch (InvalidArgumentException $ex) {
            return $this->jsonResponse($response, ['error' => $ex->getMessage()], 400);
        }
    }

    public function create(Request $request, Response $response, array $args): Response
    {
        try {
            $data = $this->parseJsonBody($request);
            $token = (string)$request->getAttribute('auth_token', '');
            $row = $this->controller->create_programacion($data, $token);
            return $this->jsonResponse($response, $row->toArray(), 201);
        } catch (InvalidArgumentException $ex) {
            return $this->jsonResponse($response, ['error' => $ex->getMessage()], 400);
        } catch (RuntimeException $ex) {
            $status = $this->httpStatusFromException($ex, 409);
            return $this->jsonResponse($response, ['error' => $ex->getMessage()], $status);
        }
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)($args['id'] ?? 0);
            $data = $this->parseJsonBody($request);
            $token = (string)$request->getAttribute('auth_token', '');
            $row = $this->controller->update_programacion($id, $data, $token);
            return $this->jsonResponse($response, $row->toArray(), 200);
        } catch (ModelNotFoundException $ex) {
            return $this->jsonResponse($response, ['error' => 'Programación de viaje no encontrada.'], 404);
        } catch (InvalidArgumentException $ex) {
            return $this->jsonResponse($response, ['error' => $ex->getMessage()], 400);
        } catch (RuntimeException $ex) {
            $status = $this->httpStatusFromException($ex, 409);
            return $this->jsonResponse($response, ['error' => $ex->getMessage()], $status);
        }
    }

    public function changeEstado(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)($args['id'] ?? 0);
            $data = $this->parseJsonBody($request);

            if (!array_key_exists('estado', $data)) {
                throw new InvalidArgumentException('El campo estado es obligatorio.');
            }

            $row = $this->controller->change_estado($id, (string)$data['estado']);
            return $this->jsonResponse($response, $row->toArray(), 200);
        } catch (ModelNotFoundException $ex) {
            return $this->jsonResponse($response, ['error' => 'Programación de viaje no encontrada.'], 404);
        } catch (InvalidArgumentException $ex) {
            return $this->jsonResponse($response, ['error' => $ex->getMessage()], 400);
        }
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)($args['id'] ?? 0);
            $row = $this->controller->delete_programacion($id);
            return $this->jsonResponse($response, $row->toArray(), 200);
        } catch (ModelNotFoundException $ex) {
            return $this->jsonResponse($response, ['error' => 'Programación de viaje no encontrada.'], 404);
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
