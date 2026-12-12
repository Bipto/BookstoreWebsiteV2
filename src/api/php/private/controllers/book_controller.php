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

        $whereGroup = new WhereGroup(new WhereILike('b.title', new Constant("%{$title}%")))
            ->and(new WhereILike('a.name', new Constant("%{$author}%")));

        if (count($genres) > 0) {
            $whereGroup->and(
                new WhereExists(
                    QueryBuilder::table('bookstore.book_genres', 'bg2')
                        ->select(new Constant(1))
                        ->where(new WhereGroup(new WhereEqual('bg2.book_id', new ColumnName('b.book_id')))
                            ->or(new WhereIn('bg2.genre_id', $genres)))
                )
            );
        }

        $query = QueryBuilder::table('bookstore.books', 'b')
            ->select(
                new ColumnName("b.book_id"),
                new ColumnName("b.title"),
                new Coalesce(
                    'authors',
                    [
                        new JsonAgg(
                            new JsonBuildObject(
                                [
                                    'author_id' => 'a.author_id',
                                    'name' => 'a.name'
                                ]
                            ),
                            ['a.name'],
                        ),
                        new JsonArray()
                    ]
                ),
                new ColumnName("b.book_description"),
                new ColumnName("b.price"),
                new ColumnName("b.stock_count"),
                new ColumnName("b.image_path"),
                new Coalesce(
                    'genres',
                    [
                        new JsonAgg(
                            new JsonBuildObject(
                                [
                                    'genre_id' => 'g.genre_id',
                                    'name' => 'g.name'
                                ]
                            ),
                            ['g.name']
                        ),
                        new JsonArray()
                    ]
                ),
            )
            ->leftJoin('bookstore.book_genres', 'b.book_id', 'bg.book_id', 'bg')
            ->leftJoin('bookstore.book_authors', 'b.book_id', 'ba.book_id', 'ba')
            ->leftJoin('bookstore.authors', 'ba.author_id', 'a.author_id', 'a')
            ->leftJoin('bookstore.genres', 'bg.genre_id', 'g.genre_id', 'g')
            ->where($whereGroup)
            ->groupBy([
                'b.book_id',
                'b.title',
                'b.book_description',
                'b.price',
                'b.stock_count',
                'b.image_path'
            ])
            ->orderBy(
                new OrderDescription('b.book_id', SortOrder::ASCENDING)
            );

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
                new Coalesce(
                    'authors',
                    [
                        new JsonAgg(
                            new DistinctJsonBuildObject(
                                [
                                    'author_id' => 'a.author_id',
                                    'name' => 'a.name'
                                ]
                            ),
                            ['a.name'],
                        ),
                        new JsonArray()
                    ]
                ),
                new ColumnName('b.book_description'),
                new ColumnName('b.price'),
                new ColumnName('b.stock_count'),
                new ColumnName('b.image_path'),
                new Coalesce(
                    'genres',
                    [
                        new JsonAgg(
                            new DistinctJsonBuildObject(
                                [
                                    'genre_id' => 'g.genre_id',
                                    'name' => 'g.name'
                                ]
                            ),
                            ['g.name']
                        ),
                        new JsonArray()
                    ]
                ),
            )
            ->leftJoin('bookstore.book_genres', 'b.book_id', 'bg.book_id', 'bg')
            ->leftJoin('bookstore.book_authors', 'b.book_id', 'ba.book_id', 'ba')
            ->leftJoin('bookstore.authors', 'ba.author_id', 'a.author_id', 'a')
            ->leftJoin('bookstore.genres', 'bg.genre_id', 'g.genre_id', 'g')
            ->where(new WhereGroup(new WhereEqual('b.book_id', new Constant($id))))
            ->groupBy([
                'b.book_id',
                'b.title',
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
            ->where(new WhereGroup(new WhereEqual('book_id', new Constant($data['book_id']))));

        try {
            $this->db->execute(
                new PostgresCompiler(),
                $query
            );

            //genres
            {
                $deleteQuery = QueryBuilder::table("bookstore.book_genres")
                    ->delete()
                    ->where(new WhereGroup(new WhereEqual('book_id', new Constant($data['book_id']))));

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
            }

            //authors
            {
                $deleteQuery = QueryBuilder::table("bookstore.book_authors")
                    ->delete()
                    ->where(new WhereGroup(new WhereEqual('book_id', new Constant($data['book_id']))));

                $this->db->execute(
                    new PostgresCompiler(),
                    $deleteQuery
                );

                foreach ($data['authors'] ?? [] as $author) {
                    $insertAuthorQuery = QueryBuilder::table("bookstore.book_authors")
                        ->insert([
                            'book_id' => $data['book_id'],
                            'author_id' => $author
                        ]);

                    $this->db->execute(
                        new PostgresCompiler(),
                        $insertAuthorQuery
                    );
                }
            }

            REST::response(200, []);
        } catch (Exception $e) {
            REST::response(500, ['error' => $e->getMessage()]);
        }
    }
}
