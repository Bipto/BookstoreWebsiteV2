<?php

require_once '/var/www/shared/rest_builder.php';
require_once '/var/www/shared/db/db.php';
require_once '/var/www/shared/db/postgres_compiler.php';

require_once '/var/www/api/private/services/book_service.php';
require_once '/var/www/api/private/services/genre_service.php';

class BookController
{
    public function __construct(private RelationalDatabase $db) {}

    public function getBooks(): void
    {
        $queryString = $_SERVER['QUERY_STRING'];
        $parameters = [];
        parse_str($queryString, $parameters);

        $title = $parameters['title'] ?? '';
        $author = $parameters['author'] ?? '';
        $genres = $parameters['genre'] ?? [];
        $limit = isset($parameters['limit']) ? (int)$parameters['limit'] : null;
        $offset = isset($parameters['offset']) ? (int)$parameters['offset'] : null;

        if (!is_array($genres)) {
            $genres = [$genres];
        }

        try {
            $data = BookService::get($this->db, null, $title, $author, $genres, $limit, $offset);
            REST::response(200, $data);
        } catch (Exception $e) {
            REST::response(500, ['error' => $e->getMessage()]);
        }
    }

    public function getBookById(int $id): void
    {
        try {
            $data = BookService::get($this->db, $id, '', '', [], null, null);
            REST::response(200, $data);
        } catch (Exception $e) {
            REST::response(500, ['error' => $e->getMessage()]);
        }
    }

    public function insertBook(): void
    {
        $data = json_decode(file_get_contents('php://input'), true);

        $insertQuery = QueryBuilder::table('bookstore.books')
            ->insert([
                'title' => $data['title'] ?? 'Invalid',
                'book_description' => $data['description'] ?? 'Invalid',
                'price' => $data['price'],
                'stock_count' => 0,
                'image_path' => $data['image_path'] ?? ''
            ]);
    }

    public function updateBook(): void
    {
        $data = json_decode(file_get_contents('php://input'), true);

        try {
            BookService::update(
                $this->db,
                $data['book_id'] ?? -1,
                $data['title'] ?? null,
                $data['description'] ?? null,
                $data['price'] ?? null,
                $data['stock_count'] ?? null,
                $data['image_path'] ?? null,
                $data['authors'] ?? null,
                $data['genres'] ?? null
            );

            REST::response(200, []);
        } catch (Exception $e) {
            REST::response(500, ['error' => $e->getMessage()]);
        }
    }
}
