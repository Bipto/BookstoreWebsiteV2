<?php

require_once '/var/www/shared/rest_builder.php';
require_once '/var/www/shared/db/db.php';
require_once '/var/www/shared/db/postgres_compiler.php';

class GenreService
{
    public static function remove(RelationalDatabase $db, int $bookId): void
    {
        $deleteQuery = QueryBuilder::table("bookstore.book_genres")
            ->delete()
            ->where(new WhereGroup(new WhereEqual('book_id', new Constant($bookId))));

        $db->execute(
            new PostgresCompiler(),
            $deleteQuery
        );
    }

    public static function insert(RelationalDatabase $db, int $bookId, int $genreId): void
    {
        $insertGenreQuery = QueryBuilder::table("bookstore.book_genres")
            ->insert([
                'book_id' => $bookId,
                'genre_id' => $genreId
            ]);

        $db->execute(
            new PostgresCompiler(),
            $insertGenreQuery
        );
    }

    public static function getAll(RelationalDatabase $db, bool $active, ?int $limit, ?int $offset): array
    {
        $query = QueryBuilder::table('bookstore.genres', 'g')
            ->select(
                new ColumnName('g.genre_id'),
                new ColumnName('g.name'),
                new ColumnCount('bg.book_id', 'book_count')
            )
            ->groupBy([
                'g.genre_id',
                'g.name'
            ]);

        $active ?
            $query->innerJoin('bookstore.book_genres', 'g.genre_id', 'bg.genre_id', 'bg') :
            $query->leftJoin('bookstore.book_genres', 'g.genre_id', 'bg.genre_id', 'bg');

        if ($limit !== null) {
            $query->limit($limit);
        }

        if ($offset !== null) {
            $query->offset($offset);
        }

        return $db->executeAndReturnAll(
            new PostgresCompiler(),
            $query
        );
    }
}
