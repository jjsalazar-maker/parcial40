<?php

use App\Middlewares\AuthMiddleware;
use App\Presentation\Repositories\ViajeRepository;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app) {
    $app->group('', function (RouteCollectorProxy $group) {
        $group->get('/seguimientos', [ViajeRepository::class, 'allSeguimientos']);
        $group->get('/seguimientos/{id:[0-9]+}', [ViajeRepository::class, 'findSeguimiento']);

        $group->get('/viajes/{programacion_id:[0-9]+}/seguimiento', [ViajeRepository::class, 'consultarSeguimiento']);
        $group->post('/viajes/{programacion_id:[0-9]+}/iniciar', [ViajeRepository::class, 'iniciar']);
        $group->patch('/viajes/{programacion_id:[0-9]+}/estado', [ViajeRepository::class, 'actualizarEstado']);
        $group->post('/viajes/{programacion_id:[0-9]+}/novedades', [ViajeRepository::class, 'registrarNovedad']);
        $group->post('/viajes/{programacion_id:[0-9]+}/finalizar', [ViajeRepository::class, 'finalizar']);
    })->add(new AuthMiddleware());
};
