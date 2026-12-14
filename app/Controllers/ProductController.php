<?php

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Services\ProductService;

class ProductController
{
   private ProductService $service;

   public function __construct()
   {
      $this->service = new ProductService();
   }

   public function index(): void
   {
      $result = $this->service->paginate(
         (int) Request::query('page', '1'),
         (int) Request::query('limit', '10'),
         Request::query('search')
      );
      Response::json(['message' => 'Products retrieved successfully'] + $result);
   }

   public function show(string $id): void
   {
      $product = $this->service->getById((int) $id);
      if ($product === null) {
         Response::json(['message' => 'Product not found'], 404);
         return;
      }
      Response::json(['message' => 'Product retrieved successfully', 'data' => $product]);
   }

   public function store(): void
   {
      $data = Request::json();
      $errors = $this->service->validate($data);
      if ($errors) {
         Response::json(['message' => 'Validation failed', 'errors' => $errors], 422);
         return;
      }
      $product = $this->service->create($data);
      header('Location: /products/' . $product->getId());
      Response::json(['message' => 'Product created successfully', 'data' => $product], 201);
   }

   public function update(string $id): void
   {
      $data = Request::json();
      $errors = $this->service->validate($data);
      if ($errors) {
         Response::json(['message' => 'Validation failed', 'errors' => $errors], 422);
         return;
      }
      $product = $this->service->update((int) $id, $data);
      if ($product === null) {
         Response::json(['message' => 'Product not found'], 404);
         return;
      }
      Response::json(['message' => 'Product updated successfully', 'data' => $product]);
   }

   public function destroy(string $id): void
   {
      if (!$this->service->delete((int) $id)) {
         Response::json(['message' => 'Product not found'], 404);
         return;
      }
      Response::json(['message' => 'Product deleted successfully']);
   }
}
