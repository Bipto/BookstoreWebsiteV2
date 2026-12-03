<?php

require_once '/var/www/shared/api.php';
require_once '/var/www/shared/utils/file_utils.php';
require_once '/var/www/shared/ui/pill.php';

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

            <div
                class="genre-section"
                x-data="{
                    selectedGenres: <?= htmlspecialchars(
                                        json_encode(
                                            array_map(
                                                fn($genre) => [
                                                    'id' => (string) $genre['genre_id'],
                                                    'name' => $genre['name']
                                                ],
                                                $currentGenres ?? []
                                            ),
                                            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
                                        ),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>,

        addGenre(select) {
            const option = select.options[select.selectedIndex];
            const id = select.value;

            if (!id) return;

            if (!this.selectedGenres.some(g => g.id === id)) {
                this.selectedGenres.push({
                    id: id,
                    name: option.dataset.name
                });
            }

            select.value = '';
        },

        removeGenre(id) {
            this.selectedGenres = this.selectedGenres.filter(
                genre => genre.id !== id
            );
        }
    }"
                x-init="console.log('Genre selector initialised:', selectedGenres)">
                <label class="genre-label">Selected genres</label>

                <div class="selected-genres">

                    <template x-if="selectedGenres.length === 0">
                        <p class="empty-genres">No genres selected yet.</p>
                    </template>

                    <template x-for="genre in selectedGenres" :key="genre.id">
                        <span class="genre-tag" :data-genre-id="genre.id">

                            <span x-text="genre.name"></span>

                            <button
                                type="button"
                                class="remove-genre"
                                @click="removeGenre(genre.id)"
                                :aria-label="'Remove ' + genre.name">
                                &times;
                            </button>

                            <input
                                type="hidden"
                                name="genres[]"
                                :value="genre.id">
                        </span>
                    </template>

                </div>

                <div class="genre-selector">
                    <label for="genres">Add a genre</label>

                    <select id="genres" @change="addGenre($el)">
                        <option value="">Choose a genre...</option>

                        <?php foreach ($genres->getData() as $genre): ?>
                            <option
                                value="<?= htmlspecialchars($genre['genre_id'] ?? '') ?>"
                                data-name="<?= htmlspecialchars($genre['name'] ?? 'Unknown') ?>">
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