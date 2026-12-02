<?php

function pill(string $text, string $id, string $inputName, bool $closeButton): string
{
    ob_start();
?>

    <span class="genre-tag" data-genre-id="<?= $id ?>">

        <?= htmlspecialchars($text) ?>

        <?php if ($closeButton): ?>
            <button
                type="button"
                class="remove-genre"
                onclick="removeGenre(this)"
                aria-label="Remove <?= htmlspecialchars($text) ?>">
                &times;
            </button>
        <?php endif ?>

        <input
            type="hidden"
            name="$<?= $inputName ?>"
            value="<?= htmlspecialchars($id) ?>">
    </span>

<?php
    return ob_get_clean();
}
