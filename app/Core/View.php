<?php

namespace App\Core;

use RuntimeException;

class View
{
   public static function render(string $view, array $data = []): void
   {
      $viewPath = __DIR__ . '/../Views/' . $view . '.php';
      if (!is_file($viewPath)) {
         throw new RuntimeException('View not found: ' . $view);
      }
      extract($data, EXTR_SKIP);
      require $viewPath;
   }
}
