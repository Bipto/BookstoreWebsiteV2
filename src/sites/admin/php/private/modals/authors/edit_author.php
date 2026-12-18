<?php

require_once '/var/www/shared/api.php';
require_once '/var/www/shared/utils/file_utils.php';
require_once '/var/www/shared/ui/ui.php';

require_once '/var/www/sites/admin/private/forms/author_form.php';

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

    <?= AuthorForm::build(
        $imagePath,
        $id,
        $data['name'] ?? 'Invalid',
        $data['description'] ?? 'Invalid',
        [],
        null
    ); ?>

<?php endif; ?>