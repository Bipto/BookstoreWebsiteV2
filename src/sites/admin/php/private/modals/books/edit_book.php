<?php

require_once '/var/www/shared/api.php';
require_once '/var/www/shared/utils/file_utils.php';
require_once '/var/www/shared/ui/ui.php';
require_once '/var/www/sites/admin/private/forms/book_form.php';

$queryString = $_SERVER['QUERY_STRING'];
$parameters = [];
parse_str($queryString, $parameters);

$id = $parameters['id'] ?? 0;

$response = API::get("/books/{$id}");
$genres = API::get("/genres");
$authors = API::get('/authors');

?>

<?php if ($response->hasError()): ?>
    <p><?= $response->getErrorMessage(); ?></p>
<?php elseif ($genres->hasError()): ?>
    <p><?= $genres->getErrorMessage(); ?></p>
<?php else: ?>
    <?php
    $data = $response->getData();
    $imagePath = getAssetUrl($data['image_path']);
    $currentGenres = json_decode($data['genres'], true);
    $currentAuthors = json_decode($data['authors'], true);

    $currentGenreItems = array_map(
        fn($genre) => [
            'id' => $genre['genre_id'],
            'name' => $genre['name']
        ],
        $currentGenres
    );

    $availableGenreItems = array_map(
        fn($genre) => [
            'id' => $genre['genre_id'],
            'name' => $genre['name']
        ],
        $genres->getData()
    );

    $currentAuthorItems = array_map(
        fn($author) => [
            'id' => $author['author_id'],
            'name' => $author['name']
        ],
        $currentAuthors
    );

    $availableAuthorItems = array_map(
        fn($author) => [
            'id' => $author['author_id'],
            'name' => $author['name']
        ],
        $authors->getData()
    );
    ?>

    <?= BookForm::build(
        'edit-book-form',
        $imagePath,
        $id,
        $data['title'] ?? '',
        $data['price'] ?? 0,
        $currentAuthorItems,
        $availableAuthorItems,
        $currentGenreItems,
        $availableGenreItems,
        $data['book_description'],
        [],
        null
    ); ?>

<?php endif; ?>