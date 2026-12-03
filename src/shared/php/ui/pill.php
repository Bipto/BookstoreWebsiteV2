<?php

class ui
{
    public static function imagePicker(string $imagePath, string $id, string $name): string
    {
        ob_start();
?>

        <div x-data="{ imagePreview: '<?= htmlspecialchars($imagePath, ENT_QUOTES) ?>' }">

            <img
                id="<?= htmlspecialchars($id, ENT_QUOTES) ?>_preview"
                :src="imagePreview"
                class="view-book-image"
                loading="lazy">

            <label for="image">Change image:</label>
            <input
                type="file"
                id="<?= htmlspecialchars($id, ENT_QUOTES) ?>"
                name="image"
                accept="image/jpeg,image/png,image/webp"
                @change="imagePreview = URL.createObjectURL($event.target.files[0])">

        </div>

    <?php
        return ob_get_clean();
    }

    public static function removablePill(string $text, string $id, string $inputName): string
    {
        ob_start();
    ?>

        <span class="genre-tag" data-genre-id="<?= $id ?>">

            <?= htmlspecialchars($text) ?>
            <button
                type="button"
                class="remove-genre"
                onclick="removeGenre(this)"
                aria-label="Remove <?= htmlspecialchars($text) ?>">
                &times;
            </button>

            <input
                type="hidden"
                name="<?= $inputName ?>"
                value="<?= htmlspecialchars($id) ?>">
        </span>

<?php
        return ob_get_clean();
    }
}
