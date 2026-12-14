<?php

namespace App\Core;

class Application
{
   public function run(): void
   {
      $router = new Router();
      require __DIR__ . '/../../routes/web.php';
      require __DIR__ . '/../../routes/api.php';
      $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
      $router->dispatch($_SERVER['REQUEST_METHOD'], $path);
   }
}
