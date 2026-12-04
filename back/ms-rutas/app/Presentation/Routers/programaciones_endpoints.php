<?php

use App\Middlewares\AuthMiddleware;
use App\Presentation\Repositories\ProgramacionRepository;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app) {
    $app->group('/programaciones', function (RouteCollectorProxy $group) {
        $group->get('', [ProgramacionRepository::class, 'all']);
        $group->get('/conductor/{conductor_id:[0-9]+}', [ProgramacionRepository::class, 'byConductor']);
        $group->get('/vehiculo/{vehiculo_id:[0-9]+}', [ProgramacionRepository::class, 'byVehiculo']);
        $group->get('/estado/{estado}', [ProgramacionRepository::class, 'byEstado']);
        $group->get('/fecha/{fecha}', [ProgramacionRepository::class, 'byFecha']);
        $group->get('/{id:[0-9]+}', [ProgramacionRepository::class, 'find']);
        $group->post('', [ProgramacionRepository::class, 'create']);
        $group->put('/{id:[0-9]+}', [ProgramacionRepository::class, 'update']);
        $group->patch('/{id:[0-9]+}/estado', [ProgramacionRepository::class, 'changeEstado']);
        $group->delete('/{id:[0-9]+}', [ProgramacionRepository::class, 'delete']);
    })->add(new AuthMiddleware());
};
