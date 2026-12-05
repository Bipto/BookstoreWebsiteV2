<?php

require_once '/var/www/shared/rest_builder.php';
require_once '/var/www/shared/db/db.php';
require_once '/var/www/shared/db/postgres_compiler.php';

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

        $query = QueryBuilder::table('bookstore.books', 'b')
            ->select(
                new ColumnName("b.book_id"),
                new ColumnName("b.title"),
                new ColumnName("COALESCE(
                    (
                        SELECT json_agg(
                            json_build_object(
                                'author_id', a.author_id,
                                'name', a.name
                            )
                            ORDER BY a.name
                        )
                        FROM bookstore.book_authors ba
                        INNER JOIN bookstore.authors a
                            ON ba.author_id = a.author_id
                        WHERE ba.book_id = b.book_id
                    ),
                    '[]'::json
                ) AS authors"),
                new ColumnName("b.book_description"),
                new ColumnName("b.price"),
                new ColumnName("b.stock_count"),
                new ColumnName("b.image_path"),
                new ColumnName("COALESCE(
                    (
                        SELECT json_agg(
                            json_build_object(
                                'genre_id', g.genre_id,
                                'name', g.name
                            )
                            ORDER BY g.name
                        )
                        FROM bookstore.book_genres bg
                        INNER JOIN bookstore.genres g
                            ON bg.genre_id = g.genre_id
                        WHERE bg.book_id = b.book_id
                    ),
                    '[]'::json
                ) AS genres")
            )
            ->leftJoin('bookstore.book_genres', 'b.book_id ', 'bg.book_id', 'bg')
            ->leftJoin('bookstore.book_authors', 'b.book_id ', 'ba.book_id', 'ba')
            ->innerJoin('bookstore.authors', 'ba.author_id', 'a.author_id', 'a')
            ->leftJoin('bookstore.genres', 'bg.genre_id', 'g.genre_id', 'g')
            ->whereILike('b.title', new Constant("%{$title}%"))
            ->whereILike('a.name', new Constant("%{$author}%"))
            ->groupBy([
                'b.book_id',
                'b.title',
                'a.name',
                'b.book_description',
                'b.price',
                'b.stock_count',
                'b.image_path'
            ]);

        if (count($genres) > 0) {
            $query->whereExists(
                QueryBuilder::table('bookstore.book_genres', 'bg2')
                    ->select(new Constant(1))
                    ->whereEqual('bg2.book_id', new ColumnName('b.book_id'))
                    ->whereIn('bg2.genre_id', $genres)
            );
        }

        if ($limit !== null) {
            $query->limit($limit);
        }

        if ($offset !== null) {
            $query->offset($offset);
        }

        try {
            $data = $this->db->executeAndReturnAll(
                new PostgresCompiler(),
                $query
            );

            REST::response(200, $data);
        } catch (Exception $e) {
            REST::response(500, ['error' => $e->getMessage()]);
        }
    }

    public function getBookById(int $id): void
    {
        $query = QueryBuilder::table('bookstore.books', 'b')
            ->select(
                new ColumnName('b.book_id'),
                new ColumnName('b.title'),
                new ColumnName("COALESCE(
                    (
                        SELECT json_agg(
                            json_build_object(
                                'author_id', a.author_id,
                                'name', a.name
                            )
                            ORDER BY a.name
                        )
                        FROM bookstore.book_authors ba
                        INNER JOIN bookstore.authors a
                            ON ba.author_id = a.author_id
                        WHERE ba.book_id = b.book_id
                    ),
                    '[]'::json
                ) AS authors"),
                new ColumnName('b.book_description'),
                new ColumnName('b.price'),
                new ColumnName('b.stock_count'),
                new ColumnName('b.image_path'),
                new ColumnName("COALESCE(
                    (
                        SELECT json_agg(
                            json_build_object(
                                'genre_id', g.genre_id,
                                'name', g.name
                            )
                            ORDER BY g.name
                        )
                        FROM bookstore.book_genres bg
                        INNER JOIN bookstore.genres g
                            ON bg.genre_id = g.genre_id
                        WHERE bg.book_id = b.book_id
                    ),
                    '[]'::json
                ) AS genres")
            )
            ->leftJoin('bookstore.book_genres', 'b.book_id ', 'bg.book_id', 'bg')
            ->leftJoin('bookstore.book_authors', 'b.book_id ', 'ba.book_id', 'ba')
            ->innerJoin('bookstore.authors', 'ba.author_id', 'a.author_id', 'a')
            ->leftJoin('bookstore.genres', 'bg.genre_id ', 'g.genre_id', 'g')
            ->whereEqual('b.book_id', new Constant($id))
            ->groupBy([
                'b.book_id',
                'b.title',
                'a.name',
                'b.book_description',
                'b.price',
                'b.stock_count',
                'b.image_path'
            ]);

        try {
            $result = $this->db->executeAndReturnOne(
                new PostgresCompiler(),
                $query
            );

            REST::response(200, $result);
        } catch (Exception $e) {
            REST::response(500, ['error' => $e->getMessage()]);
        }
    }

    public function updateBook(): void
    {
        $data = json_decode(file_get_contents('php://input'), true);

        $updates = [
            'title' => $data['title'],
            'book_description' => $data['description'],
            'price' => $data['price']
        ];

        if (isset($data['image_path'])) {
            $updates['image_path'] = $data['image_path'];
        }

        $query = QueryBuilder::table('bookstore.books')
            ->update($updates)
            ->whereEqual('book_id', new Constant($data['book_id']));

        try {
            $this->db->execute(
                new PostgresCompiler(),
                $query
            );

            $deleteQuery = QueryBuilder::table("bookstore.book_genres")
                ->delete()
                ->whereEqual('book_id', new Constant($data['book_id']));

            $this->db->execute(
                new PostgresCompiler(),
                $deleteQuery
            );

            foreach ($data['genres'] ?? [] as $genre) {
                $insertGenreQuery = QueryBuilder::table("bookstore.book_genres")
                    ->insert([
                        'book_id' => $data['book_id'],
                        'genre_id' => $genre
                    ]);

                $this->db->execute(
                    new PostgresCompiler(),
                    $insertGenreQuery
                );
            }

            REST::response(200, []);
        } catch (Exception $e) {
            REST::response(500, ['error' => $e->getMessage()]);
        }
    }
}
