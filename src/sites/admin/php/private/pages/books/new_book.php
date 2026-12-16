<?php

require_once '/var/www/shared/api.php';
require_once '/var/www/shared/utils/file_utils.php';
require_once '/var/www/shared/ui/ui.php';
require_once '/var/www/sites/admin/private/forms/book_form.php';

$id = $parameters['id'] ?? 0;

$genres = API::get("/genres");
$authors = API::get('/authors');

?>

<?php if ($genres->hasError()): ?>
    <p><?= $genres->getErrorMessage(); ?></p>
<?php else: ?>
    <?php
    $imagePath = '';
    $currentGenres = [];
    $currentAuthors = [];
    $bookDescription = '';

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
        $availableAuthorItems,
        $bookDescription,
        [
            'Create'
        ]
    ); ?>

<?php endif; ?>