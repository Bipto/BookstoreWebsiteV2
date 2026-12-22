<?php

require_once '/var/www/shared/api.php';
require_once '/var/www/shared/utils/file_utils.php';
require_once '/var/www/shared/ui/ui.php';

require_once '/var/www/sites/admin/private/forms/user_form.php';

$queryString = $_SERVER['QUERY_STRING'];
$parameters = [];
parse_str($queryString, $parameters);

$id = $parameters['id'] ?? 0;
$response = API::get("/user/{$id}");

?>

<?php if ($response->hasError()): ?>
    <p><?= $response->getErrorMessage(); ?></p>
<?php else: ?>
    <?php
    $data = $response->getData();
    ?>

    <?= UserForm::build(
        $id,
        $data['email'] ?? 'Invalid',
        $data['first_name'] ?? 'Invalid',
        $data['last_name'] ?? 'Invalid',
        $data['admin'] ?? false,
        [],
        null
    ); ?>

<?php endif; ?>