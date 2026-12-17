<?php

require_once '/var/www/shared/rest_builder.php';
require_once '/var/www/shared/db/db.php';
require_once '/var/www/shared/db/postgres_compiler.php';

class AuthorService
{
    public static function insert(RelationalDatabase $db, string $email, string $firstName, string $lastName, string $password): void
    {
        $query = QueryBuilder::table("bookstore.users")
            ->insert(
                [
                    'email' => $email,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'password' => $password
                ]
            );

        $db->execute(
            new PostgresCompiler(),
            $query
        );
    }

    public static function getAll(RelationalDatabase $db, ?int $limit, ?int $offset): array
    {
        $query = AuthorService::queryAuthors($db, $limit, $offset, null);
        return $db->executeAndReturnAll(
            new PostgresCompiler(),
            $query
        );
    }

    public static function getById(RelationalDatabase $db, int $authorId): array
    {
        $query = AuthorService::queryAuthors($db, null, null, $authorId);
        return $db->executeAndReturnOne(
            new PostgresCompiler(),
            $query
        );
    }

    public static function update(RelationalDatabase $db, int $bookId, ?string $name, ?string $description, ?string $imagePath): void
    {
        $updates = [];

        if ($name)
            $updates['name'] = $name;

        if ($description)
            $updates['description'] = $description;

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

    private static function queryAuthors(RelationalDatabase $db, ?int $limit, ?int $offset, ?int $id): QueryBuilder
    {
        $query = QueryBuilder::table('bookstore.authors', 'a')
            ->select(
                new ColumnName("a.author_id"),
                new ColumnName("a.name"),
                new ColumnName("a.description"),
                new ColumnName("a.image_path")
            );

        if ($id !== null) {
            $query->where(new WhereGroup(new WhereEqual('a.author_id', new Constant($id))));
        }

        if ($limit !== null) {
            $query->limit($limit);
        }

        if ($offset !== null) {
            $query->offset($offset);
        }

        return $query;
    }
}
