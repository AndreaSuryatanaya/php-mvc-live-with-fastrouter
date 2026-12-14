<?php

use App\Core\Router;
use App\Controllers\HomeController;
use App\Controllers\AboutController;
use App\Controllers\ProductPageController;


/** @var Router $router */
$router->get('/', [HomeController::class, 'index']);
$router->get('/about', [AboutController::class, 'index']);


$router->get('/catalog', [ProductPageController::class, 'index']);
