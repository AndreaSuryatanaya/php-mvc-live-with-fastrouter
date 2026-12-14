<?php

namespace App\Models;

use JsonSerializable;

class Product implements JsonSerializable
{
   public function __construct(
      private int $id,
      private string $name,
      private int $price,
      private string $createdAt,
      private string $updatedAt
   ) {}

   public static function fromArray(array $data): self
   {
      return new self(
         (int) $data['id'],
         $data['name'],
         (int) $data['price'],
         $data['created_at'],
         $data['updated_at']
      );
   }

   public function getId(): int
   {
      return $this->id;
   }
   public function getName(): string
   {
      return $this->name;
   }
   public function getPrice(): int
   {
      return $this->price;
   }
   public function getCreatedAt(): string
   {
      return $this->createdAt;
   }
   public function getUpdatedAt(): string
   {
      return $this->updatedAt;
   }

   public function toArray(): array
   {
      return [
         'id' => $this->id,
         'name' => $this->name,
         'price' => $this->price,
         'created_at' => $this->createdAt,
         'updated_at' => $this->updatedAt
      ];
   }

   public function jsonSerialize(): array
   {
      return $this->toArray();
   }
}
