<?php

declare(strict_types=1);

use Stijnhau\HealthBundle\Controller\HealthController;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

/*
 * /health
 *
 * stijnhau_health:
 *     resource: '@StijnhauHealthBundle/config/routes.php'
 *
 * Docker or a load balancer asks it, so it must be reachable without being signed in.
 */
return static function (RoutingConfigurator $routes): void {
    $routes->add(HealthController::ROUTE, '/health')
        ->controller(HealthController::class)
        ->methods(['GET']);
};
