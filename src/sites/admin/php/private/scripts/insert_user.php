<?php

require_once '/var/www/shared/rest_builder.php';
require_once '/var/www/shared/api.php';
require_once '/var/www/shared/utils/file_utils.php';
require_once '/var/www/shared/utils/file_utils.php';

try {
    $data = $_POST;
    API::post("/users", $data);
    REST::response(200, []);
} catch (RuntimeException $e) {
    REST::response(401, ['error' => $e->getMessage()]);
}
