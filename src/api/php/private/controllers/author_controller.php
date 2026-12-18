<?php

require_once '/var/www/shared/rest_builder.php';
require_once '/var/www/shared/db/db.php';
require_once '/var/www/shared/db/postgres_compiler.php';

require_once '/var/www/api/private/services/author_service.php';

class AuthorController
{
    public function __construct(private RelationalDatabase $db) {}

    public function getAuthors(): void
    {
        $queryString = $_SERVER['QUERY_STRING'];
        $parameters = [];
        parse_str($queryString, $parameters);

        $limit = isset($parameters['limit']) ? (int)$parameters['limit'] : null;
        $offset = isset($parameters['offset']) ? (int)$parameters['offset'] : null;

        try {
            $data = AuthorService::getAll($this->db, $limit, $offset);
            REST::response(200, $data);
        } catch (Exception $e) {
            REST::response(500, ['error' => $e->getMessage()]);
        }
    }

    public function getAuthorById(int $id): void
    {
        try {
            $data = AuthorService::getById($this->db, $id);
            REST::response(200, $data);
        } catch (Exception $e) {
            REST::response(500, ['error' => $e->getMessage()]);
        }
    }

    public function insertAuthor(): void
    {
        $data = json_decode(file_get_contents('php://input'), true);

        try {
            AuthorService::insert(
                $this->db,
                $data['name'] ?? null,
                $data['description'] ?? null,
                $data['image_path'] ?? null
            );
            REST::response(200, []);
        } catch (Exception $e) {
            REST::response(500, ['error' => $e->getMessage()]);
        }
    }

    public function updateAuthor(): void
    {
        $data = json_decode(file_get_contents('php://input'), true);

        try {
            AuthorService::update(
                $this->db,
                $data['author_id'] ?? -1,
                $data['name'] ?? null,
                $data['description'] ?? null,
                $data['image_path'] ?? null
            );
            REST::response(200, []);
        } catch (Exception $e) {
            REST::response(500, ['error' => $e->getMessage()]);
        }
    }
}
