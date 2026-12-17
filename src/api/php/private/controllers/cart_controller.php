<?php

require_once '/var/www/shared/db/db.php';
require_once '/var/www/shared/db/postgres_compiler.php';

require_once '/var/www/api/private/services/cart_service.php';

class CartController
{
    public function __construct(private RelationalDatabase $db) {}

    public function getCart(): void
    {
        try {
            $data = CartService::getFromEmail(
                $this->db,
                $_GET['email'] ?? ''
            );
            REST::response(200, $data);
        } catch (Exception $e) {
            REST::response(500, ['error' => 'An error occurred accessing te database']);
        }
    }

    public function removeItem(): void
    {
        try {
            CartService::remove($this->db, $_GET['id'] ?? -1);
            REST::response(200, []);
        } catch (Exception $e) {
            REST::response(500, ['error' => 'An error occurred processing the request']);
        }
    }

    public function addBook(): void
    {
        $data = json_decode(file_get_contents('php://input'), true);

        try {
            $userId = UserService::getId(
                $this->db,
                $data['email'] ?? ''
            );

            if (!$userId) {
                REST::response(500, ['error' => 'Invalid user account']);
            }

            $quantity = $data['quantity'] ?? 1;

            $insertQuery = QueryBuilder::table('bookstore.cart_items')
                ->insert([
                    'user_id' => $userId,
                    'book_id' => $data['bookId'] ?? -1,
                    'quantity' => $quantity
                ]);
            $this->db->execute(new PostgresCompiler(), $insertQuery);

            REST::response(200, []);
        } catch (Exception $e) {
            REST::response(500, ['error' => 'An error occurred processing the request']);
        }
    }
}
