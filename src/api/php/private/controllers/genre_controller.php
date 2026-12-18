<?php

require_once '/var/www/shared/rest_builder.php';
require_once '/var/www/shared/db/db.php';
require_once '/var/www/shared/db/postgres_compiler.php';

class GenreController
{
    public function __construct(private RelationalDatabase $db) {}

    public function getGenres(): void
    {
        $queryString = $_SERVER['QUERY_STRING'];
        $parameters = [];
        parse_str($queryString, $parameters);

        try {
            $data = GenreService::getAll(
                $this->db,
                $parameters['active'] ?? false,
                $parameters['limit'] ?? null,
                $parameters['offset'] ?? null
            );
            REST::response(200, $data);
        } catch (Exception $e) {
            REST::response(500, ['error' => 'An error occurred accessing the database']);
        }
    }

    public function getGenreById(int $id): void
    {
        $queryBuilder = QueryBuilder::table('bookstore.genres', 'g')
            ->select(
                new ColumnName('genre_id'),
                new ColumnName('name'),
                new ColumnName('description')
            )
            ->where(new WhereGroup(new WhereEqual('genre_id', new Constant($id))));

        $results = $this->db->executeAndReturnOne(
            new PostgresCompiler(),
            $queryBuilder
        );

        try {
            if ($results === false) {
                REST::response(404, ['error' => 'An invalid genre ID was entered']);
            } else {
                REST::response(200, $results);
            }
        } catch (Exception $e) {
            REST::response(500, ['error' => 'An error occurred accessing the database']);
        }
    }

    public function insertGenre(): void
    {
        $data = json_decode(file_get_contents('php://input'), true);

        try {
            GenreService::insert(
                $this->db,
                $data['name'] ?? null,
                $data['description'] ?? null
            );

            REST::response(200, []);
        } catch (Exception $e) {
            REST::response(500, ['error' => $e->getMessage()]);
        }
    }

    public function updateGenre(): void
    {
        $data = json_decode(file_get_contents('php://input'), true);

        try {
            GenreService::update(
                $this->db,
                $data['genre_id'] ?? -1,
                $data['name'] ?? null,
                $data['description'] ?? null
            );

            REST::response(200, []);
        } catch (Exception $e) {
            REST::response(500, ['error' => $e->getMessage()]);
        }
    }
}
