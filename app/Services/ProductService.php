<?php

namespace App\Services;

use App\Models\Product;
use App\Repositories\ProductRepository;
use RuntimeException;

class ProductService
{
   private ProductRepository $repository;

   public function __construct()
   {
      $this->repository = new ProductRepository();
   }

   /** @return Product[] */
   public function getAll(): array
   {
      return $this->repository->findAll();
   }

   public function getById(int $id): ?Product
   {
      return $this->repository->findById($id);
   }

   public function validate(array $data): array
   {
      $errors = [];
      if (!is_string($data['name'] ?? null) || trim($data['name']) === '') {
         $errors['name'] = 'Name is required';
      }
      if (!is_int($data['price'] ?? null) || $data['price'] < 0) {
         $errors['price'] = 'Price must be a non-negative integer';
      }
      return $errors;
   }

   public function create(array $data): Product
   {
      $id = $this->repository->create($data);
      $product = $this->repository->findById($id);
      if ($product === null) {
         throw new RuntimeException('Failed to retrieve created product');
      }
      return $product;
   }

   public function update(int $id, array $data): ?Product
   {
      if ($this->repository->findById($id) === null) {
         return null;
      }
      $this->repository->update($id, $data);
      return $this->repository->findById($id);
   }

   public function delete(int $id): bool
   {
      return $this->repository->delete($id);
   }

   public function paginate(int $page, int $limit, string $search = ''): array
   {
      $page = max(1, min(1000000, $page));
      $limit = max(1, min(100, $limit));
      $offset = ($page - 1) * $limit;
      $total = $this->repository->count($search);
      return [
         'data' => $this->repository->paginate($limit, $offset, $search),
         'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'total_pages' => (int) ceil($total / $limit)
         ]
      ];
   }
}
