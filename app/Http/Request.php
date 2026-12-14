<?php

namespace App\Http;

class Request
{
   public static function json(): array
   {
      $data = json_decode(file_get_contents('php://input'), true);
      return is_array($data) ? $data : [];
   }

   public static function query(string $key, string $default = ''): string
   {
      $value = $_GET[$key] ?? $default;
      return is_string($value) ? $value : $default;
   }
}
