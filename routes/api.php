<?php

use App\Core\Router;
use App\Controllers\ProductController;

/** @var Router $router */
$router->get('/products', [ProductController::class, 'index']);
$router->get('/products/{id:[0-9]+}', [ProductController::class, 'show']);
$router->post('/products', [ProductController::class, 'store']);
$router->put('/products/{id:[0-9]+}', [ProductController::class, 'update']);
$router->delete('/products/{id:[0-9]+}', [ProductController::class, 'destroy']);
