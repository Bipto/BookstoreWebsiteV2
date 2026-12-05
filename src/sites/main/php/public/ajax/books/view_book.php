<?php

require_once '/var/www/shared/api.php';
require_once '/var/www/shared/utils/file_utils.php';

$id = $_GET['id'] ?? 1;
$response = API::get("/books/{$id}");

?>

<?php if ($response->hasError()): ?>
    <h3>Could not find book: <?= $id ?></h3>
<?php else: ?>
    <?php
    $data = $response->getData();
    $imagePath = sanitiseAssetUrl(getAssetUrl($data['image_path']));
    $price = ($data['price'] ?? 0);
    $formattedPrice = number_format($price, 2);
    ?>

    <div class='view-book'>
        <h1><?= $data['title'] ?></h1>

        <?php foreach (json_decode($data['authors'], true) ?? [] as $author): ?>
            <h2><?= $author['name'] ?? 'Unknown author' ?></h2>
        <?php endforeach ?>


        <img src='<?= $imagePath ?>' class='view-book-image' loading='lazy'>
        <h4>£<?= $formattedPrice ?></h4>
        <p><?= $data['book_description'] ?></p>
        <button class='add-to-cart' onclick='AddToCart(<?= $id ?>)'>Add to cart</button>
    </div>

<?php endif ?>