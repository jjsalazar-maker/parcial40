<?php

use App\Middlewares\AuthMiddleware;
use App\Presentation\Repositories\RutasRepository;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app) {
    $app->group('/rutas', function (RouteCollectorProxy $group) {
        $group->get('', [RutasRepository::class, 'all']);
        $group->get('/ciudad/{ciudad}', [RutasRepository::class, 'byCiudad']);
        $group->get('/tiempos-estimados', [RutasRepository::class, 'tiemposEstimados']);
        $group->get('/{id:[0-9]+}/tiempo-estimado', [RutasRepository::class, 'tiempoEstimadoById']);
        $group->get('/{id:[0-9]+}', [RutasRepository::class, 'find']);
        $group->post('', [RutasRepository::class, 'create']);
        $group->put('/{id:[0-9]+}', [RutasRepository::class, 'update']);
        $group->delete('/{id:[0-9]+}', [RutasRepository::class, 'delete']);
    })->add(new AuthMiddleware());
};
