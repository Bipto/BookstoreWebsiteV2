<?php

require_once '/var/www/shared/db/db.php';
require_once '/var/www/shared/router.php';

require_once '/var/www/api/private/url_validator.php';
require_once '/var/www/api/private/controllers/auth_controller.php';
require_once '/var/www/api/private/controllers/author_controller.php';
require_once '/var/www/api/private/controllers/book_controller.php';
require_once '/var/www/api/private/controllers/cart_controller.php';
require_once '/var/www/api/private/controllers/genre_controller.php';
require_once '/var/www/api/private/controllers/user_controller.php';

//handle authorization of requesting URL
$allowedOrigins = [
    "",
    'http://localhost',
    'http://admin.localhost',
];

if (!UrlValidator::validate($allowedOrigins)) {
    exit;
}

function openDB(): RelationalDatabase
{
    return new RelationalDatabase(
        $_ENV['POSTGRES_DRIVER'],
        $_ENV['POSTGRES_HOST'],
        $_ENV['POSTGRES_PORT'],
        $_ENV['POSTGRES_DB'],
        $_ENV['POSTGRES_USER'],
        $_ENV['POSTGRES_PASSWORD'],
        $_ENV['POSTGRES_CHARSET']
    );
}

try {
    $db = openDB();
    $router = new Router();
    $authController = new AuthController($db);
    $authorController = new AuthorController($db);
    $bookController = new BookController($db);
    $cartController = new CartController($db);
    $genreController = new GenreController($db);
    $userController = new UserController($db);

    $router->get(
        '/books',
        [$bookController, 'getBooks'],
        false
    );
    $router->post(
        '/books',
        [$bookController, 'insertBook'],
        false
    );
    $router->put(
        '/books',
        [$bookController, 'updateBook'],
        false
    );
    $router->get(
        '/books/{id}',
        fn($id) => $bookController->getBookById((int)$id),
        false
    );
    $router->get(
        '/authors',
        [$authorController, 'getAuthors'],
        false
    );
    $router->post(
        '/authors',
        [$authorController, 'insertAuthor'],
        false
    );
    $router->get(
        '/authors/{id}',
        fn($id) => $authorController->getAuthorById((int)$id),
        false
    );
    $router->put(
        '/authors',
        [$authorController, 'updateAuthor'],
        false
    );
    $router->get(
        '/genres',
        [$genreController, 'getGenres'],
        false
    );
    $router->put(
        '/genres',
        [$genreController, 'updateGenre'],
        false
    );
    $router->post(
        '/genres',
        [$genreController, 'insertGenre'],
        false
    );
    $router->get(
        '/genres/{id}',
        fn($id) => $genreController->getGenreById((int)$id),
        false
    );
    $router->get(
        '/users',
        [$userController, 'getUsers'],
        false
    );
    $router->put(
        '/users',
        [$userController, 'updateUser'],
        false
    );
    $router->get(
        '/user/{id}',
        fn($id) => $userController->getUserById((int)$id),
        false
    );
    $router->post(
        '/users',
        [$userController, 'addUser'],
        false
    );
    $router->post(
        '/cart',
        [$cartController, 'addBook'],
        false
    );
    $router->get(
        '/cart',
        [$cartController, 'getCart'],
        false
    );
    $router->delete(
        '/cart',
        [$cartController, 'removeItem'],
        false
    );
    $router->post(
        '/auth/login',
        [$authController, 'handleLogin'],
        false
    );
    $router->dispatch();
} catch (Exception $e) {
    REST::response(500, ['error' => 'Failed to connect to database']);
}
