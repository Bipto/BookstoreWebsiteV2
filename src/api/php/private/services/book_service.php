<?php

require_once '/var/www/shared/rest_builder.php';
require_once '/var/www/shared/db/db.php';
require_once '/var/www/shared/db/postgres_compiler.php';

class BookService
{
    public static function get(RelationalDatabase $db, ?int $id, string $title, string $authorName, array $genres, ?int $limit, ?int $offset): array
    {
        $searchFilterQuery = $id ?
            new WhereGroup(new WhereEqual('b.book_id', new Constant($id))) :
            new WhereGroup(new WhereILike('b.title', new Constant("%{$title}%")));

        if (!empty($authorName)) {
            $searchFilterQuery->and(
                new WhereExists(
                    QueryBuilder::table('bookstore.book_authors', 'ba2')
                        ->select(new Constant(1))
                        ->innerJoin(
                            'bookstore.authors',
                            'ba2.author_id',
                            'a2.author_id',
                            'a2'
                        )
                        ->where(
                            new WhereGroup(
                                new WhereEqual('ba2.book_id', new ColumnName('b.book_id'))
                            )->and(
                                new WhereILike(
                                    'a2.name',
                                    new Constant("%{$authorName}%")
                                )
                            )
                        )
                )
            );
        }

        if (count($genres) > 0) {
            $searchFilterQuery->and(
                new WhereExists(
                    QueryBuilder::table('bookstore.book_genres', 'bg2')
                        ->select(new Constant(1))
                        ->where(
                            new WhereGroup(
                                new WhereEqual('bg2.book_id', new ColumnName('b.book_id'))
                            )->and(
                                new WhereIn('bg2.genre_id', $genres)
                            )
                        )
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
                        QueryBuilder::table('bookstore.book_authors', 'ba')
                            ->select(
                                new JsonAgg(
                                    new JsonBuildObject([
                                        'author_id' => 'a.author_id',
                                        'name' => 'a.name'
                                    ])
                                )
                            )
                            ->innerJoin(
                                'bookstore.authors',
                                'ba.author_id',
                                'a.author_id',
                                'a'
                            )
                            ->where(
                                new WhereGroup(
                                    new WhereEqual('ba.book_id', new ColumnName('b.book_id'))
                                )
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
                        QueryBuilder::table('bookstore.book_genres', 'bg')
                            ->select(
                                new JsonAgg(
                                    new JsonBuildObject([
                                        'genre_id' => 'g.genre_id',
                                        'name' => 'g.name'
                                    ])
                                )
                            )
                            ->innerJoin('bookstore.genres', 'bg.genre_id', 'g.genre_id', 'g')
                            ->where(
                                new WhereGroup(new WhereEqual('bg.book_id', new ColumnName('b.book_id')))
                            ),
                        new JsonArray()
                    ]
                ),
            )
            ->where($searchFilterQuery)
            ->orderBy(
                new OrderDescription('b.book_id', SortOrder::ASCENDING)
            );

        if ($limit !== null) {
            $query->limit($limit);
        }

        if ($offset !== null) {
            $query->offset($offset);
        }

        return $id ? $db->executeAndReturnOne(
            new PostgresCompiler(),
            $query
        ) : $db->executeAndReturnAll(new PostgresCompiler(), $query);
    }

    public static function insert(
        RelationalDatabase $db,
        int $bookId,
        string $title,
        string $description,
        float $price,
        int $stockCount,
        string $imagePath,
        array $authors,
        array $genres
    ): void {

        //update book
        {
            $updates = [];

            if ($title)
                $updates['title'] = $title;

            if ($description)
                $updates['book_description'] = $description;

            if ($price)
                $updates['price'] = $price;

            if ($stockCount)
                $updates['stock_count'] = $stockCount;

            if ($imagePath)
                $updates['image_path'] = $imagePath;

            if (count($updates) > 0) {
                $query = QueryBuilder::table('bookstore.books')
                    ->update($updates)
                    ->where(new WhereGroup(new WhereEqual('book_id', new Constant($bookId))));

                $db->execute(
                    new PostgresCompiler(),
                    $query
                );
            }
        }

        if ($genres)
            BookService::updateGenres($db, $bookId, $genres);


        if ($authors)
            BookService::updateAuthors($db, $bookId, $authors);
    }

    public static function update(
        RelationalDatabase $db,
        int $bookId,
        ?string $title,
        ?string $description,
        ?float $price,
        ?int $stockCount,
        ?string $imagePath,
        ?array $authors,
        ?array $genres
    ): void {

        //update book
        {
            $updates = [];

            if ($title)
                $updates['title'] = $title;

            if ($description)
                $updates['book_description'] = $description;

            if ($price)
                $updates['price'] = $price;

            if ($stockCount)
                $updates['stock_count'] = $stockCount;

            if ($imagePath)
                $updates['image_path'] = $imagePath;

            $query = QueryBuilder::table('bookstore.books')
                ->update($updates)
                ->where(new WhereGroup(new WhereEqual('book_id', new Constant($bookId))));

            $db->execute(
                new PostgresCompiler(),
                $query
            );
        }

        if ($genres)
            BookService::updateGenres($db, $bookId, $genres);


        if ($authors)
            BookService::updateAuthors($db, $bookId, $authors);
    }

    private static function updateGenres(RelationalDatabase $db, int $bookId, array $genres): void
    {
        $deleteQuery = QueryBuilder::table("bookstore.book_genres")
            ->delete()
            ->where(new WhereGroup(new WhereEqual('book_id', new Constant($bookId))));

        $db->execute(
            new PostgresCompiler(),
            $deleteQuery
        );

        foreach ($genres ?? [] as $genre) {
            $insertGenreQuery = QueryBuilder::table("bookstore.book_genres")
                ->insert([
                    'book_id' => $bookId,
                    'genre_id' => $genre
                ]);

            $db->execute(
                new PostgresCompiler(),
                $insertGenreQuery
            );
        }
    }

    private static function updateAuthors(RelationalDatabase $db, int $bookId, array $authors): void
    {
        $deleteQuery = QueryBuilder::table("bookstore.book_authors")
            ->delete()
            ->where(new WhereGroup(new WhereEqual('book_id', new Constant($bookId))));

        $db->execute(
            new PostgresCompiler(),
            $deleteQuery
        );

        foreach ($authors ?? [] as $author) {
            $insertAuthorQuery = QueryBuilder::table("bookstore.book_authors")
                ->insert([
                    'book_id' => $bookId,
                    'author_id' => $author
                ]);

            $db->execute(
                new PostgresCompiler(),
                $insertAuthorQuery
            );
        }
    }
}
