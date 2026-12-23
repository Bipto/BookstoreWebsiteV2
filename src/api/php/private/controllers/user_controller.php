<?php

require_once '/var/www/shared/rest_builder.php';
require_once '/var/www/shared/db/db.php';
require_once '/var/www/shared/db/postgres_compiler.php';

require_once '/var/www/api/private/services/user_service.php';

class UserController
{
    public function __construct(private RelationalDatabase $db) {}

    public function addUser(): void
    {
        $data = json_decode(file_get_contents('php://input'), true);
        $password = password_hash($data['password'] ?? '', PASSWORD_DEFAULT);

        try {
            UserService::insert(
                $this->db,
                $data['email'] ?? '',
                $data['firstName'] ?? '',
                $data['lastName'] ?? '',
                $password
            );
            REST::response(201, []);
        } catch (Exception $e) {
            REST::response(500, ['error' => $e->getMessage()]);
        }
    }

    public function getUsers(): void
    {
        try {
            $data = UserService::get($this->db);
            REST::response(200, $data);
        } catch (Exception $e) {
            REST::response(500, ['error' => $e->getMessage()]);
        }
    }

    public function getUserById(int $id): void
    {
        try {
            $data = UserService::getById($this->db, $id);
            REST::response(200, $data);
        } catch (Exception $e) {
            REST::response(500, ['error' => $e->getMessage()]);
        }
    }

    public function updateUser(): void
    {
        $data = json_decode(file_get_contents('php://input'), true);

        try {
            UserService::update(
                $this->db,
                $data['user_id'] ?? -1,
                $data['email'] ?? null,
                $data['first_name'] ?? null,
                $data['last_name'] ?? null,
                $data['password'] ?? null,
                $data['admin'] ?? null,
            );
            REST::response(200, []);
        } catch (Exception $e) {
            REST::response(500, ['error' => $e->getMessage()]);
        }
    }
}
