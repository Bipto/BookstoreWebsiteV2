<?php

class BookForm
{
    private function __construct() {}

    public static function build(
        string $formId,
        string $imagePath,
        string $id,
        string $title,
        float $price,
        array $currentAuthors,
        array $availableAuthors,
        array $currentGenres,
        array $availableGenres,
        string $description,
        ?array $buttons,
        ?string $formTitle
    ): string {
        ob_start();
?>

        <form
            id="edit-book-form"
            method="POST"
            enctype="multipart/form-data">

            <div class="edit-modal-form">

                <?php if ($formTitle): ?>
                    <h3><?= $formTitle ?></h3>
                <?php endif ?>

                <?= ui::imagePicker($imagePath, 'book-image-preview', 'image') ?>

                <input type="hidden" name="book_id" value="<?= $id ?>">

                <label for="title">Title:</label>
                <input
                    type="text"
                    id="title"
                    name="title"
                    value="<?= htmlspecialchars($title) ?>">

                <label for="price">Price(£):</label>
                <input
                    type="number"
                    id="price"
                    name="price"
                    min="0"
                    step="any"
                    value="<?= htmlspecialchars($price) ?>">

                <?= ui::multiSelect(
                    $currentAuthors,
                    $availableAuthors,
                    'authors[]',
                    'Selected authors',
                    'Add an author',
                    'Choose an author...',
                    'No authors selected yet.'
                ); ?>

                <?= ui::multiSelect(
                    $currentGenres,
                    $availableGenres,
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
                    style="width: 100%; resize: none;"><?= htmlspecialchars($description) ?></textarea>


                <?php if (count($buttons) > 0): ?>
                    <div class="button-container" style="float: right; margin-top: 15px; margin-bottom: 15px">
                        <?php foreach ($buttons as $button): ?>
                            <button type="button" class="btn btn-primary" id="<?= $button['id'] ?>"><?= $button['text'] ?? 'Button' ?></button>
                        <?php endforeach ?>
                    </div>
                <?php endif ?>


            </div>

        </form>

<?php
        return ob_get_clean();
    }
}
