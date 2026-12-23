<?php

require_once '/var/www/shared/rest_builder.php';
require_once '/var/www/shared/db/db.php';
require_once '/var/www/shared/db/postgres_compiler.php';

class UserService
{
    public static function insert(RelationalDatabase $db, string $email, string $firstName, string $lastName, string $password, bool $admin = false): void
    {
        $query = QueryBuilder::table("bookstore.users")
            ->insert(
                [
                    'email' => $email,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'password' => $password,
                    'admin' => $admin
                ]
            );

        $db->execute(
            new PostgresCompiler(),
            $query
        );
    }

    public static function get(RelationalDatabase $db): array
    {
        $query = QueryBuilder::table('bookstore.users', 'u')
            ->select(
                new ColumnName("u.user_id"),
                new ColumnName("u.email"),
                new ColumnName("u.first_name"),
                new ColumnName("u.last_name"),
                new ColumnName("u.admin")
            );
        return $db->executeAndReturnAll(
            new PostgresCompiler(),
            $query
        );
    }

    public static function getId(RelationalDatabase $db, string $email): ?int
    {
        $selectQuery = QueryBuilder::table('bookstore.users')
            ->select(new ColumnName('user_id'))
            ->where(new WhereGroup(new WhereEqual('email', new Constant($email))));

        $data = $db->executeAndReturnOne(
            new PostgresCompiler(),
            $selectQuery
        );

        return $data['user_id'] ?? null;
    }

    public static function getById(RelationalDatabase $db, int $id): array
    {
        $query = QueryBuilder::table('bookstore.users', 'u')
            ->select(
                new ColumnName("u.user_id"),
                new ColumnName("u.email"),
                new ColumnName("u.first_name"),
                new ColumnName("u.last_name"),
                new ColumnName("u.admin")
            )
            ->where(new WhereGroup(new WhereEqual('user_id', new Constant($id))));
        return $db->executeAndReturnOne(
            new PostgresCompiler(),
            $query
        );
    }

    public static function update(
        RelationalDatabase $db,
        int $userId,
        ?string $email,
        ?string $first_name,
        ?string $last_name,
        ?string $password,
        ?bool $admin
    ): void {
        $updates = [];

        if ($email)
            $updates['email'] = $email;

        if ($first_name)
            $updates['first_name'] = $first_name;

        if ($last_name)
            $updates['last_name'] = $last_name;

        if ($password)
            $updates['password'] = $password;

        if ($admin)
            $updates['admin'] = $admin;

        if (count($updates) > 0) {
            $query = QueryBuilder::table('bookstore.users')
                ->update($updates)
                ->where(new WhereGroup(new WhereEqual('user_id', new Constant($userId))));

            $db->execute(
                new PostgresCompiler(),
                $query
            );
        }
    }
}
