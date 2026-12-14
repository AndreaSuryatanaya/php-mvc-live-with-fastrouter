<?php

namespace App\Config;

use PDO;

class Database
{
   public static function connect(): PDO
   {
      return new PDO(
         'sqlite:' . __DIR__ . '/../../database/database.sqlite',
         null,
         null,
         [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
         ]
      );
   }
}
