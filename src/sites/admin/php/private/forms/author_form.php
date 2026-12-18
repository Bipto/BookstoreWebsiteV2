<?php

class AuthorForm
{
    private function __construct() {}

    public static function build(
        string $imagePath,
        ?string $id,
        string $name,
        string $description,
        ?array $buttons,
        ?string $formTitle
    ): string {
        ob_start();
?>

        <form
            id="edit-author-form"
            method="POST"
            enctype="multipart/form-data">

            <div class="edit-modal-form">

                <?php if ($formTitle): ?>
                    <h3><?= $formTitle ?></h3>
                <?php endif ?>

                <input type="hidden" name="author_id" value="<?= $id ?>">
                <?= ui::imagePicker($imagePath, 'author-image-preview', 'image') ?>

                <label for="name">Name:</label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    value="<?= htmlspecialchars($name) ?>">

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
