# Tutorial PHP Native MVC — Composer & FastRoute

Modul tahap awal: membangun REST API produk dan halaman katalog menggunakan PHP Native, Composer, FastRoute 1.x, PDO, dan SQLite.

> Catatan: modul ini merekonstruksi implementasi dari pembelajaran sebelumnya menjadi satu contoh konsisten. Nama method dan struktur mengikuti pembahasan yang tersedia; beberapa detail implementasi disusun ulang karena source code lengkap project lokal tidak tersedia. Gunakan sebagai referensi, bukan instruksi menimpa project yang sudah berjalan. Contoh belum diuji pada environment lokal peserta.

## 1. Persiapan

Gunakan PHP 8.1 atau lebih baru, Composer 2, VS Code, Intelephense, dan Thunder Client (opsional). Pada macOS, jika Homebrew sudah tersedia:

```bash
brew install php composer
php -v
composer --version
php -m | grep -i sqlite
```

Pastikan `PDO` dan `pdo_sqlite` aktif. Buat project:

```bash
mkdir php-fastroute
cd php-fastroute
composer init
composer require 'nikic/fast-route:^1.3'
```

Constraint `^1.3` mengizinkan versi kompatibel hingga sebelum 2.0; pada pembelajaran sebelumnya Composer memasang 1.4.0. Composer mengelola dependency, `composer.lock` mengunci versi, dan `vendor/autoload.php` memuat class secara otomatis.

## 2. PSR-4 Autoloading

Tambahkan konfigurasi berikut ke `composer.json` (pertahankan metadata lain yang sudah ada):

```json
{
  "require": {"nikic/fast-route": "^1.3"},
  "autoload": {"psr-4": {"App\\": "app/"}}
}
```

```bash
composer dump-autoload
mkdir -p app/{Controllers,Core,Http,Config,Models,Repositories,Services,Views/products} public routes database
```

Namespace `App\Controllers` dipetakan ke `app/Controllers`. Nama file dan class harus sesuai, termasuk kapitalisasi.

## 3. Routing dasar

Sebagai latihan pertama, isi `public/index.php` dengan kode berikut. File ini nantinya diganti dengan front controller final pada tahap 10.

```php
<?php
require_once __DIR__ . '/../vendor/autoload.php';

use FastRoute\Dispatcher;
use FastRoute\RouteCollector;
use function FastRoute\simpleDispatcher;

$dispatcher = simpleDispatcher(function (RouteCollector $routes): void {
    $routes->addRoute('GET', '/', fn() => 'Home');
    $routes->addRoute('GET', '/about', fn() => 'About');
    $routes->addRoute('GET', '/products/{id:[0-9]+}', fn($id) => 'Product ' . $id);
});

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$routeInfo = $dispatcher->dispatch($_SERVER['REQUEST_METHOD'], $path);

switch ($routeInfo[0]) {
    case Dispatcher::NOT_FOUND:
        http_response_code(404);
        echo 'Not found';
        break;
    case Dispatcher::METHOD_NOT_ALLOWED:
        http_response_code(405);
        header('Allow: ' . implode(', ', $routeInfo[1]));
        echo 'Method not allowed';
        break;
    case Dispatcher::FOUND:
        echo $routeInfo[1](...array_values($routeInfo[2]));
        break;
}
```

```bash
php -S localhost:8000 -t public public/index.php
```

Di terminal lain: `curl -i http://localhost:8000/products/1`.

`dispatch()` menghasilkan status pencocokan, handler, dan parameter route ketika ditemukan. Regex `[0-9]+` membatasi ID menjadi digit. `parse_url()` membuang query string dari path. FastRoute mencocokkan route; aplikasi sendiri menjalankan handler.

## 4. Controller

`app/Controllers/HomeController.php`:

```php
<?php
namespace App\Controllers;

class HomeController
{
    public function index(): void
    {
        echo 'Home';
    }
}
```

`app/Controllers/AboutController.php`:

```php
<?php
namespace App\Controllers;

class AboutController
{
    public function index(): void
    {
        echo 'About';
    }
}
```

Controller menangani HTTP request dan memilih response. Handler berbentuk `[HomeController::class, 'index']` menyimpan nama class dan method, bukan object yang sudah dibuat. Pada Router final kita akan menginstansiasi class tersebut.

## 5. Request dan Response helper

`app/Http/Request.php`:

```php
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
```

`app/Http/Response.php`:

```php
<?php
namespace App\Http;

class Response
{
    public static function json(array $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($data, JSON_THROW_ON_ERROR);
    }
}
```

`php://input` membaca raw request body. `json_decode(..., true)` mengubah JSON object menjadi associative array. Helper sederhana ini memperlakukan JSON invalid sebagai array kosong; validasi akan menolaknya pada endpoint create/update. Penanganan malformed JSON khusus belum menjadi scope.

## 6. Database SQLite dan PDO

`app/Config/Database.php`:

```php
<?php
namespace App\Config;

use PDO;

class Database
{
    public static function connect(): PDO
    {
        return new PDO('sqlite:' . __DIR__ . '/../../database/database.sqlite', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]);
    }
}
```

`database/migrate.php`:

```php
<?php
require_once __DIR__ . '/../vendor/autoload.php';

use App\Config\Database;

$pdo = Database::connect();
$pdo->exec('CREATE TABLE IF NOT EXISTS products (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    price INTEGER NOT NULL CHECK(price >= 0),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
)');
echo 'Migration completed' . PHP_EOL;
```

```bash
php database/migrate.php
sqlite3 database/database.sqlite
```

Di SQLite shell jalankan `.tables`, `.schema products`, `SELECT * FROM products;`, lalu `.quit`. Harga disimpan sebagai integer rupiah. Migration ini membuat tabel jika belum ada, bukan mengubah skema tabel lama.

## 7. Entity Model

`app/Models/Product.php`:

```php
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
        return new self((int) $data['id'], $data['name'], (int) $data['price'],
            $data['created_at'], $data['updated_at']);
    }

    public function getId(): int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getPrice(): int { return $this->price; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getUpdatedAt(): string { return $this->updatedAt; }

    public function toArray(): array
    {
        return [
            'id' => $this->id, 'name' => $this->name, 'price' => $this->price,
            'created_at' => $this->createdAt, 'updated_at' => $this->updatedAt
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
```

Encapsulation melindungi property private; getter menyediakan akses. `fromArray()` melakukan object hydration. `toArray()` melakukan konversi kembali. `JsonSerializable` membuat `json_encode()` memanggil `jsonSerialize()` secara otomatis. Tanpa interface tersebut, object dengan seluruh property private umumnya menjadi `{}`. Constructor property promotion di atas setara dengan deklarasi property dan assignment constructor terpisah.

## 8. Repository Pattern

`app/Repositories/ProductRepository.php`:

```php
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
```

Prepared statement memisahkan SQL dari nilai input. `array_map()` mengubah setiap row menjadi object Product. `?Product` berarti Product atau null. `execute()` pada update menunjukkan keberhasilan eksekusi, bukan jaminan row berubah. Search menggunakan pola LIKE; `%` dan `_` tetap berfungsi sebagai wildcard.

## 9. Service Layer, validasi, search dan pagination

`app/Services/ProductService.php`:

```php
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
                'page' => $page, 'limit' => $limit, 'total' => $total,
                'total_pages' => (int) ceil($total / $limit)
            ]
        ];
    }
}
```

Service mengatur business logic; Controller memanggil validasi sebelum create/update. Pagination menggunakan `offset = (page - 1) * limit`. Contoh page 3, limit 5 menghasilkan offset 10. Count harus memakai filter yang sama agar metadata konsisten. PUT pada contoh ini memerlukan seluruh field produk.

## 10. REST API Controller dan Router final

`app/Controllers/ProductController.php`:

```php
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
```

`app/Core/Router.php`:

```php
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

    public function get(string $path, array $handler): void { $this->add('GET', $path, $handler); }
    public function post(string $path, array $handler): void { $this->add('POST', $path, $handler); }
    public function put(string $path, array $handler): void { $this->add('PUT', $path, $handler); }
    public function delete(string $path, array $handler): void { $this->add('DELETE', $path, $handler); }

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
```

`routes/api.php`:

```php
<?php
use App\Core\Router;
use App\Controllers\ProductController;

/** @var Router $router */
$router->get('/products', [ProductController::class, 'index']);
$router->get('/products/{id:[0-9]+}', [ProductController::class, 'show']);
$router->post('/products', [ProductController::class, 'store']);
$router->put('/products/{id:[0-9]+}', [ProductController::class, 'update']);
$router->delete('/products/{id:[0-9]+}', [ProductController::class, 'destroy']);
```

`routes/web.php`:

```php
<?php
use App\Core\Router;
use App\Controllers\HomeController;
use App\Controllers\AboutController;

/** @var Router $router */
$router->get('/', [HomeController::class, 'index']);
$router->get('/about', [AboutController::class, 'index']);
```

`app/Core/Application.php`:

```php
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
```

Ganti `public/index.php` dengan front controller final:

```php
<?php
require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Application;

$app = new Application();
$app->run();
```

Application mengatur bootstrap dan pemuatan route. `require` mewarisi scope sehingga `$router` tersedia di file route. Router melakukan dispatch dan menjalankan controller. Contoh ini menggunakan instansiasi langsung, belum memakai DI container.

## 11. Testing REST API

Pastikan migration sudah dijalankan dan server aktif. Jalankan dari terminal lain:

```bash
curl -i http://localhost:8000/
curl -i http://localhost:8000/about
curl -i -X POST http://localhost:8000/products -H 'Content-Type: application/json' -d '{"name":"iPhone 15","price":12000000}'
curl -i -X POST http://localhost:8000/products -H 'Content-Type: application/json' -d '{"name":"MacBook Air","price":15000000}'
curl -i http://localhost:8000/products
curl -i http://localhost:8000/products/1
curl -i 'http://localhost:8000/products?page=1&limit=5&search=iphone'
curl -i -X PUT http://localhost:8000/products/1 -H 'Content-Type: application/json' -d '{"name":"iPhone 16 Pro","price":18000000}'
curl -i -X POST http://localhost:8000/products -H 'Content-Type: application/json' -d '{}'
curl -i http://localhost:8000/products/999999
curl -i -X PATCH http://localhost:8000/products/1
curl -i http://localhost:8000/unknown
```

Gunakan ID aktual dari response create. Untuk delete, pilih ID yang memang ingin dihapus:

```bash
curl -i -X DELETE http://localhost:8000/products/1
```

| Operasi | Status yang diharapkan |
|---|---|
| GET berhasil | 200 |
| POST berhasil | 201 dan Location header |
| PUT/DELETE berhasil | 200 |
| Data/route tidak ditemukan | 404 |
| Method tidak didukung | 405 |
| Validasi gagal | 422 |

Contoh response create (ID dan timestamp mengikuti database):

```json
{"message":"Product created successfully","data":{"id":1,"name":"iPhone 15","price":12000000,"created_at":"2026-12-14 08:00:00","updated_at":"2026-12-14 08:00:00"}}
```

Pada Thunder Client, pilih method, masukkan URL, dan gunakan Body > JSON untuk POST/PUT. Periksa status, response body, dan header.

## 12. View Renderer — batas akhir tahap awal

`app/Core/View.php`:

```php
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
```

`extract()` mengubah key array menjadi variable dalam scope method. `EXTR_SKIP` mencegah overwrite variable yang sudah ada. `require` menjalankan template dengan scope tersebut. Nama view harus berasal dari kode aplikasi, bukan input pengguna.

`app/Controllers/ProductPageController.php`:

```php
<?php
namespace App\Controllers;

use App\Core\View;

class ProductPageController
{
    public function index(): void
    {
        View::render('products/index', [
            'title' => 'Product Catalog',
            'description' => 'Welcome to our product catalog'
        ]);
    }
}
```

`app/Views/products/index.php`:

```php
<?php
/** @var string $title */
/** @var string $description */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
</head>
<body>
    <h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
    <p><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></p>
</body>
</html>
```

Tambahkan ke `routes/web.php` (import diletakkan bersama import lainnya):

```php
use App\Controllers\ProductPageController;

$router->get('/catalog', [ProductPageController::class, 'index']);
```

Buka `http://localhost:8000/catalog`. Halaman menampilkan Product Catalog dan Welcome to our product catalog. `<?= ... ?>` adalah shorthand echo. `htmlspecialchars()` melakukan escaping pada konteks HTML text/atribut yang dikutip. PHPDoc membantu IDE memahami variable dinamis tetapi tidak menciptakan variable saat runtime.

### 12.1 Latihan integrasi Model ke View (sudah dibahas, opsional)

Tahap terakhir yang dikonfirmasi berhasil adalah rendering title dan description. Integrasi katalog database berikut telah dijelaskan sebelumnya, tetapi belum dikonfirmasi dijalankan. Untuk latihan, tambahkan import `use App\Services\ProductService;` pada ProductPageController dan ganti method index:

```php
public function index(): void
{
    $service = new ProductService();
    View::render('products/index', [
        'title' => 'Product Catalog',
        'description' => 'Welcome to our product catalog',
        'products' => $service->getAll()
    ]);
}
```

Tambahkan `/** @var \App\Models\Product[] $products */` pada blok PHPDoc template. Sisipkan tabel berikut sebelum `</body>`:

```php
<table border="1" cellpadding="12">
    <thead><tr><th>ID</th><th>Product Name</th><th>Price</th></tr></thead>
    <tbody>
    <?php if (empty($products)): ?>
        <tr><td colspan="3">No products available.</td></tr>
    <?php else: ?>
        <?php foreach ($products as $product): ?>
            <tr>
                <td><?= $product->getId() ?></td>
                <td><?= htmlspecialchars($product->getName(), ENT_QUOTES, 'UTF-8') ?></td>
                <td>Rp <?= number_format($product->getPrice(), 0, ',', '.') ?></td>
            </tr>
        <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
</table>
```

Alternative syntax `foreach ... endforeach` dan `if ... endif` memudahkan pencampuran HTML dan PHP. Tambahkan produk melalui API dan refresh katalog untuk melihat data yang sama.

## 13. Struktur dan arsitektur

```text
php-fastroute/
├── app/
│   ├── Config/Database.php
│   ├── Controllers/
│   │   ├── HomeController.php
│   │   ├── AboutController.php
│   │   ├── ProductController.php
│   │   └── ProductPageController.php
│   ├── Core/{Application,Router,View}.php
│   ├── Http/{Request,Response}.php
│   ├── Models/Product.php
│   ├── Repositories/ProductRepository.php
│   ├── Services/ProductService.php
│   └── Views/products/index.php
├── database/{migrate.php,database.sqlite}
├── public/index.php
├── routes/{api.php,web.php}
├── vendor/
├── composer.json
└── composer.lock
```

```mermaid
flowchart TD
    Client --> Front[public/index.php]
    Front --> Application --> Router[Router / FastRoute]
    Router --> API[ProductController]
    Router --> Page[ProductPageController]
    API --> Service[ProductService]
    Page --> Service
    Service --> Repository[ProductRepository]
    Repository --> DB[(SQLite / PDO)]
    Repository --> Model[Product Entity]
    API --> JSON[JSON Response]
    Page --> View[View Renderer]
    View --> HTML[HTML Response]
```

Model merepresentasikan data; View menyajikan data; Controller mengoordinasikan request. Service dan Repository merupakan layer tambahan, bukan syarat wajib MVC. Pemisahan ini memungkinkan API dan halaman HTML menggunakan business logic yang sama.

## 14. Troubleshooting dari pembelajaran

| Diagnostic | Penyebab dan solusi |
|---|---|
| Cannot modify header information — headers already sent | Output sudah dikirim sebelum header. Periksa whitespace sebelum `<?php`, BOM, echo, print_r, dan var_dump. |
| Cannot set response code | Penyebab sama: status harus ditentukan sebelum output dikirim. |
| Unexpected FullyQualifiedName | Deklarasi namespace tidak boleh diawali backslash: gunakan `namespace App\Controllers;`. |
| Imported class Dispatcher is not used | Import belum dipakai; hapus jika memang tidak diperlukan atau gunakan pada switch dispatch. |
| Undefined variable $router (P1008) | Pastikan Application membuat `$router` sebelum require; tambahkan PHPDoc `/** @var Router $router */`. |
| Expected array, found null/Product (P1006) | Ubah return type Service menjadi Product atau ?Product sesuai kontrak. |
| Expected array/string/ArrayAccess, found Product | Gunakan `$product->getId()` bukan `$product['id']`. |
| Undefined variable $title/$description | Pastikan Controller mengirim key yang benar dan tambahkan PHPDoc pada View. |
| Cannot redeclare function boolval() pada stub Intelephense | Kemungkinan diagnostic extension. Clear Cache dan Reload Window; jangan edit stub bawaan. |

### Memeriksa output sebelum PHP tag

```bash
xxd -l 32 public/index.php
```

File PHP-only harus dimulai dengan byte `3c 3f 70 68 70` (`<?php`). Pada debugging sebelumnya terlihat byte `0a` sebelum tag, yaitu newline yang dapat memicu output dini. Hapus newline tersebut. Simpan UTF-8 tanpa BOM dan jangan gunakan closing tag pada file PHP-only.

Untuk debugging tanpa mencemari response JSON gunakan `error_log(print_r($routeInfo, true));`, bukan echo/print_r langsung.

### Syntax checking

```bash
find app routes public database -name '*.php' -exec php -l {} \;
composer dump-autoload
```

Lint hanya memeriksa syntax; tetap lakukan HTTP testing untuk memeriksa perilaku runtime.

### Testing object secara terpisah

Buat `test.php` pada root:

```php
<?php
require_once __DIR__ . '/vendor/autoload.php';
use App\Repositories\ProductRepository;

$repository = new ProductRepository();
foreach ($repository->findAll() as $product) {
    echo get_class($product) . PHP_EOL;
    echo $product->getName() . PHP_EOL;
}
```

Jalankan `php test.php`. Jika database kosong, tidak ada output perulangan.

## 15. Checklist akhir

- [ ] Composer dan FastRoute terpasang.
- [ ] PSR-4 autoloading berjalan.
- [ ] Static/dynamic route dan 404/405 berjalan.
- [ ] SQLite migration berhasil.
- [ ] CRUD REST API dan validasi berjalan.
- [ ] Search dan pagination berjalan.
- [ ] Repository mengembalikan Product object.
- [ ] Service dan Controller menggunakan return type dan getter yang benar.
- [ ] JSON serialization berjalan.
- [ ] Route web dan API terpisah.
- [ ] View Renderer menampilkan title dan description.
- [ ] PHPDoc View dan route ditambahkan.
- [ ] Opsional: katalog dinamis dari database.

## Batas scope

Modul berhenti pada View Renderer dasar. Layout inheritance, output buffering, reusable navbar/footer, template engine lanjutan, form CRUD HTML, authentication, middleware, dan deployment production tidak diimplementasikan. Contoh menggunakan PHP development server, bukan konfigurasi production. Penanganan exception terpusat, keamanan akses API, dan pengujian otomatis juga belum menjadi bagian tahap ini.

Referensi dokumentasi: [Composer](https://getcomposer.org/doc/), [FastRoute](https://github.com/nikic/FastRoute), [PHP Manual](https://www.php.net/manual/en/).
