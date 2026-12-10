<?php

require_once '/var/www/shared/api.php';
require_once '/var/www/shared/utils/file_utils.php';
require_once '/var/www/shared/ui/ui.php';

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

    <form
        id="edit-book-form"
        method="POST"
        enctype="multipart/form-data">

        <div class="edit-modal-form">

            <?= ui::imagePicker($imagePath, 'book-image-preview', 'image') ?>

            <input type="hidden" name="book_id" value="<?= $id ?>">

            <label for="title">Title:</label>
            <input
                type="text"
                id="title"
                name="title"
                value="<?= htmlspecialchars($data['title']) ?>">

            <label for="price">Price(£):</label>
            <input
                type="number"
                id="price"
                name="price"
                min="0"
                step="any"
                value="<?= htmlspecialchars($data['price']) ?>">

            <?= ui::multiSelect(
                $currentAuthorItems,
                $availableAuthorItems,
                'authors[]',
                'Selected authors',
                'Add an author',
                'Choose an author...',
                'No authors selected yet.'
            ); ?>

            <?= ui::multiSelect(
                $currentGenreItems,
                $availableGenreItems,
                'genres[]',
                'Selected genres',
                'Add a genre',
                'Choose a genre...',
                'No genres selected yet.'
            ); ?>

            <label for="description">Description:</label>
            <textarea
                id="description"
                name="description"
                rows="15"
                style="width: 100%; resize: none;"><?= htmlspecialchars($data['book_description']) ?></textarea>

        </div>

    </form>
<?php endif; ?>