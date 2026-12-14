<?php

namespace App\Controllers;

use App\Core\View;
use App\Services\ProductService;

class ProductPageController
{
   public function index(): void
   {
      $service = new ProductService();
      View::render('products/index', [
         'title' => 'Product Catalog',
         'description' => 'Welcome to our product catalog',
         'products' => $service->getAll()
      ]);
   }
}
