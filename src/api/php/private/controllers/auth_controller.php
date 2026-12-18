<?php

require_once '/var/www/shared/rest_builder.php';
require_once '/var/www/shared/db/db.php';
require_once '/var/www/shared/db/postgres_compiler.php';

require_once '/var/www/api/private/services/auth_service.php';

class AuthController
{
    public function __construct(private RelationalDatabase $db) {}

    public function handleLogin(): void
    {
        $data = json_decode(file_get_contents('php://input'), true);

        $loginStatus = AuthService::validateLogin($this->db, $data['email'], $data['password']);

        if ($loginStatus === LoginStatus::VALIDATED) {
            REST::response(200, []);
        } else if ($loginStatus === LoginStatus::INVALID_PASSWORD) {
            REST::response(401, ['error' => 'The provided details are incorrect']);
        } else if ($loginStatus === LoginStatus::NO_ACCOUNT) {
            REST::response(401, ['error' => 'An account could not be found with the provided email']);
        } else {
            REST::response(500, ['error' => 'An error occurred accessing the database']);
        }
    }
}
