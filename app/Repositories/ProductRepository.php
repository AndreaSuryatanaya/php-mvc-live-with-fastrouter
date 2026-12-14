<?php

namespace App\Repositories;

use App\Config\Database;
use App\Models\Product;
use PDO;

class ProductRepository
{
   private PDO $pdo;

   public function __construct()
   {
      $this->pdo = Database::connect();
   }

   /** @return Product[] */
   public function findAll(): array
   {
      $rows = $this->pdo->query('SELECT * FROM products ORDER BY id DESC')->fetchAll();
      return array_map(fn(array $row): Product => Product::fromArray($row), $rows);
   }

   public function findById(int $id): ?Product
   {
      $statement = $this->pdo->prepare('SELECT * FROM products WHERE id = :id');
      $statement->execute(['id' => $id]);
      $row = $statement->fetch();
      return $row === false ? null : Product::fromArray($row);
   }

   public function create(array $data): int
   {
      $statement = $this->pdo->prepare('INSERT INTO products (name, price) VALUES (:name, :price)');
      $statement->execute(['name' => $data['name'], 'price' => $data['price']]);
      return (int) $this->pdo->lastInsertId();
   }

   public function update(int $id, array $data): bool
   {
      $statement = $this->pdo->prepare('UPDATE products SET name = :name, price = :price, updated_at = CURRENT_TIMESTAMP WHERE id = :id');
      return $statement->execute(['id' => $id, 'name' => $data['name'], 'price' => $data['price']]);
   }

   public function delete(int $id): bool
   {
      $statement = $this->pdo->prepare('DELETE FROM products WHERE id = :id');
      $statement->execute(['id' => $id]);
      return $statement->rowCount() > 0;
   }

   /** @return Product[] */
   public function paginate(int $limit, int $offset, string $search = ''): array
   {
      $statement = $this->pdo->prepare('SELECT * FROM products WHERE name LIKE :search ORDER BY id DESC LIMIT :limit OFFSET :offset');
      $statement->bindValue(':search', '%' . $search . '%', PDO::PARAM_STR);
      $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
      $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
      $statement->execute();
      return array_map(fn(array $row): Product => Product::fromArray($row), $statement->fetchAll());
   }

   public function count(string $search = ''): int
   {
      $statement = $this->pdo->prepare('SELECT COUNT(*) FROM products WHERE name LIKE :search');
      $statement->execute(['search' => '%' . $search . '%']);
      return (int) $statement->fetchColumn();
   }
}
