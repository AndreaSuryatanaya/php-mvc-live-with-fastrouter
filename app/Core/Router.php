<?php

namespace App\Core;

use App\Http\Response;
use FastRoute\Dispatcher;
use FastRoute\RouteCollector;
use function FastRoute\simpleDispatcher;

class Router
{
   private array $routes = [];

   public function add(string $method, string $path, array $handler): void
   {
      $this->routes[] = ['method' => $method, 'path' => $path, 'handler' => $handler];
   }

   public function get(string $path, array $handler): void
   {
      $this->add('GET', $path, $handler);
   }
   public function post(string $path, array $handler): void
   {
      $this->add('POST', $path, $handler);
   }
   public function put(string $path, array $handler): void
   {
      $this->add('PUT', $path, $handler);
   }
   public function delete(string $path, array $handler): void
   {
      $this->add('DELETE', $path, $handler);
   }

   public function dispatch(string $method, string $path): void
   {
      $dispatcher = simpleDispatcher(function (RouteCollector $collector): void {
         foreach ($this->routes as $route) {
            $collector->addRoute($route['method'], $route['path'], $route['handler']);
         }
      });
      $routeInfo = $dispatcher->dispatch($method, $path);
      switch ($routeInfo[0]) {
         case Dispatcher::NOT_FOUND:
            Response::json(['message' => 'Route not found'], 404);
            break;
         case Dispatcher::METHOD_NOT_ALLOWED:
            header('Allow: ' . implode(', ', $routeInfo[1]));
            Response::json(['message' => 'Method not allowed'], 405);
            break;
         case Dispatcher::FOUND:
            [$controller, $action] = $routeInfo[1];
            $instance = new $controller();
            $instance->$action(...array_values($routeInfo[2]));
            break;
      }
   }
}
