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
            [
                'text' => 'Create',
                'id' => 'create-book-button'
            ]
        ],
        'Create a new book'
    ); ?>

    <script>
        const btn = document.getElementById('create-book-button');
        btn.addEventListener('click', async () => {
            console.log("Button clicked!")

            const form = document.getElementById('edit-book-form');
            if (!form.reportValidity()) {
                return;
            }

            const formData = new FormData(form);

            try {
                const response = await fetch("/book/new", {
                    method: "POST",
                    body: formData
                });

                if (!response.ok) {
                    throw new Error(`HTTP error: ${response.status}`);
                }

                const result = await response.text();
                alert("Book created");

            } catch (error) {
                alert("Failed to create book: " + error);
            }
        });
    </script>

<?php endif; ?>