<?php

require_once '/var/www/shared/rest_builder.php';
require_once '/var/www/shared/db/db.php';
require_once '/var/www/shared/db/postgres_compiler.php';

class GenreService
{
    public static function insert(RelationalDatabase $db, string $name, string $description): void
    {
        $insertQuery = QueryBuilder::table("bookstore.genres")
            ->insert([
                'name' => $name,
                'description' => $description
            ]);

        $db->execute(
            new PostgresCompiler(),
            $insertQuery
        );
    }

    public static function update(RelationalDatabase $db, int $genreId, ?string $name, ?string $description): void
    {
        $updates = [];

        if ($name) {
            $updates['name'] = $name;
        }

        if ($description) {
            $updates['description'] = $description;
        }

        if (count($updates) > 0) {
            $updateQuery = QueryBuilder::table("bookstore.genres")
                ->update($updates)
                ->where(new WhereGroup(new WhereEqual('genre_id', new Constant($genreId))));

            $db->execute(
                new PostgresCompiler(),
                $updateQuery
            );
        }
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

        $query->orderBy(new OrderDescription('g.genre_id', SortOrder::ASCENDING));

        return $db->executeAndReturnAll(
            new PostgresCompiler(),
            $query
        );
    }
}
