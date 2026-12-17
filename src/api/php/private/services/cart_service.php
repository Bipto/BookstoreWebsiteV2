<?php

require_once '/var/www/shared/rest_builder.php';
require_once '/var/www/shared/db/db.php';
require_once '/var/www/shared/db/postgres_compiler.php';

class CartService
{
    public static function getFromEmail(RelationalDatabase $db, string $email): array
    {
        $query = QueryBuilder::table('bookstore.books', 'b')
            ->select(
                new ColumnName('cart_item_id'),
                new ColumnName('title'),
                new ColumnName("COALESCE(
                json_agg(
                        json_build_object(
                            'author_id', a.author_id,
                            'name', a.name
                        )
                        ORDER BY a.name
                    ) FILTER (WHERE a.name IS NOT NULL),
                    '[]'::json
                ) AS authors"),
                new ColumnName('price'),
                new ColumnName('b.image_path'),
                new ColumnName('quantity')
            )
            ->innerJoin('bookstore.cart_items', 'ci.book_id', 'b.book_id', 'ci')
            ->innerJoin('bookstore.users', 'u.user_id', 'ci.user_id', 'u')
            ->innerJoin('bookstore.book_authors', 'b.book_id', 'ba.book_id', 'ba')
            ->innerJoin('bookstore.authors', 'a.author_id', 'ba.author_id', 'a')
            ->where(new WhereGroup(new WhereEqual('email', new Constant($email))))
            ->groupBy([
                'ci.cart_item_id',
                'b.title',
                'b.price',
                'b.image_path',
                'ci.quantity'
            ]);

        return $db->executeAndReturnAll(
            new PostgresCompiler(),
            $query
        );
    }

    public static function remove(RelationalDatabase $db, int $cartItemId): void
    {
        $query = QueryBuilder::table('bookstore.cart_items')
            ->delete()
            ->where(new WhereGroup(new WhereEqual('cart_item_id', new Constant($cartItemId))));

        $db->execute(
            new PostgresCompiler(),
            $query
        );
    }

    public static function insert(RelationalDatabase $db, int $userId, int $bookId, int $quantity): void
    {
        $insertQuery = QueryBuilder::table('bookstore.cart_items')
            ->insert([
                'user_id' => $userId,
                'book_id' => $bookId,
                'quantity' => $quantity
            ]);
        $db->execute(new PostgresCompiler(), $insertQuery);
    }
}
