<?php

require_once '/var/www/shared/api.php';
require_once '/var/www/shared/utils/file_utils.php';

$queryString = $_SERVER['QUERY_STRING'];
$parameters = [];
parse_str($queryString, $parameters);

$id = $parameters['id'] ?? 0;

$response = API::get("/books/{$id}");
$genres = API::get("/genres");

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
    ?>

    <form
        id="edit-book-form"
        method="POST"
        enctype="multipart/form-data">

        <div class="edit-modal-form">

            <img
                id="book-image-preview"
                src="<?= htmlspecialchars($imagePath) ?>"
                class="view-book-image"
                loading="lazy">

            <label for="image">Change image:</label>
            <input
                type="file"
                id="image"
                name="image"
                accept="image/jpeg,image/png,image/webp">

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

            <div class="genre-section">
                <label class="genre-label">Selected genres</label>

                <div class="selected-genres">
                    <?php if (!empty($currentGenres)): ?>
                        <?php foreach ($currentGenres as $genre): ?>
                            <span class="genre-tag">
                                <?= htmlspecialchars($genre['name']) ?>
                                <button type="button" aria-label="Remove <?= htmlspecialchars($genre['name']) ?>">
                                    &times;
                                </button>
                            </span>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="empty-genres">No genres selected yet.</p>
                    <?php endif; ?>
                </div>

                <div class="genre-selector">
                    <label for="genres">Add a genre</label>

                    <select id="genres" name="genres">
                        <option value="">Choose a genre...</option>

                        <?php foreach ($genres->getData() as $genre): ?>
                            <option value="<?= htmlspecialchars($genre['genre_id'] ?? '') ?>">
                                <?= htmlspecialchars($genre['name'] ?? 'Unknown') ?>
                            </option>
                        <?php endforeach ?>
                    </select>
                </div>
            </div>


            <label for="description">Description:</label>
            <textarea
                id="description"
                name="description"
                rows="15"
                style="width: 100%; resize: none;"><?= htmlspecialchars($data['book_description']) ?></textarea>

        </div>

    </form>
<?php endif; ?>