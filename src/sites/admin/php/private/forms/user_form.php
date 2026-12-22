<?php

class UserForm
{
    private function __construct() {}

    public static function build(
        ?string $id,
        string $email,
        string $firstName,
        string $lastName,
        bool $admin,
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

                <label for="name">Email:</label>
                <input
                    type="text"
                    id="email"
                    name="email"
                    value="<?= htmlspecialchars($email) ?>">

                <label for="first_name">First Name:</label>
                <input
                    type="text"
                    id="first_name"
                    name="first_name"
                    value="<?= htmlspecialchars($firstName) ?>">

                <label for="first_name">Last Name:</label>
                <input
                    type="text"
                    id="last_name"
                    name="last_name"
                    value="<?= htmlspecialchars($lastName) ?>">

                <div class="checkbox-container">
                    <label for="admin">Admin:</label>
                    <input type="checkbox" id="admin" name="admin" <?= $admin ? 'checked' : '' ?>>
                </div>

                <style>
                    .checkbox-container {
                        display: flex;
                        align-items: center;
                        gap: 5px;
                    }
                </style>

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
