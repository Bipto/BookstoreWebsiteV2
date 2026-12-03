<?php

require_once '/var/www/shared/api.php';
require_once '/var/www/shared/utils/file_utils.php';
require_once '/var/www/shared/ui/ui.php';

$queryString = $_SERVER['QUERY_STRING'];
$parameters = [];
parse_str($queryString, $parameters);

$id = $parameters['id'] ?? 0;

$response = API::get("/authors/{$id}");

?>

<?php if ($response->hasError()): ?>
    <p><?= $response->getErrorMessage(); ?></p>
<?php else: ?>
    <?php
    $data = $response->getData();
    $imagePath = getAssetUrl($data['image_path']);
    ?>

    <form
        id="edit-author-form"
        method="POST"
        enctype="multipart/form-data">

        <div class="edit-modal-form">

            <input type="hidden" name="author_id" value="<?= $id ?>">
            <?= ui::imagePicker($imagePath, 'author-image-preview', 'image') ?>

            <label for="name">Name:</label>
            <input
                type="text"
                id="name"
                name="name"
                value="<?= htmlspecialchars($data['name']) ?>">

            <label for="description">Description:</label>
            <textarea
                id="description"
                name="description"
                rows="15"
                style="width: 100%; resize: none;"><?= htmlspecialchars($data['description']) ?></textarea>

        </div>

    </form>
<?php endif; ?>