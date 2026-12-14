<?php

/** @var string $title */
/** @var string $description */

/** @var \App\Models\Product[] $products */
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


   <table border="1" cellpadding="12">
      <thead>
         <tr>
            <th>ID</th>
            <th>Product Name</th>
            <th>Price</th>
         </tr>
      </thead>
      <tbody>
         <?php if (empty($products)): ?>
            <tr>
               <td colspan="3">No products available.</td>
            </tr>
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

</body>

</html>