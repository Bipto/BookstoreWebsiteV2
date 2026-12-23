<?php

session_start();

require_once '/var/www/shared/router.php';
require_once '/var/www/shared/ajax.php';

$router = new Router();
$router->get('/', function () {
    echo '<h2>Dashboard</h2>';
}, true);

$router->get('/users', function () {
    echo AJAX::call('/users/table', 'page-content');
}, true);
$router->get('/users/table', '/var/www/sites/admin/private/pages/users/user_table.php', false);
$router->get('/user/edit', '/var/www/sites/admin/private/modals/users/edit_user.php', false);
$router->post('/user/update', '/var/www/sites/admin/private/scripts/update_user.php', false);
$router->get('/user/new', '/var/www/sites/admin/private/pages/users/new_user.php', true);
$router->post('/user/new', '/var/www/sites/admin/private/scripts/insert_user.php', false);


$router->get('/authors', function () {
    echo AJAX::call('/authors/table', 'page-content');
}, true);
$router->get('/authors/table', '/var/www/sites/admin/private/pages/authors/author_table.php', false);
$router->get('/author/edit', '/var/www/sites/admin/private/modals/authors/edit_author.php', false);
$router->post('/author/update', '/var/www/sites/admin/private/scripts/update_author.php', false);
$router->get('/author/new', '/var/www/sites/admin/private/pages/authors/new_author.php', true);
$router->post('/author/new', '/var/www/sites/admin/private/scripts/insert_author.php', false);

$router->get('/books', function () {
    echo AJAX::call('/books/table', 'page-content');
}, true);
$router->get('/books/table', '/var/www/sites/admin/private/pages/books/book_table.php', false);
$router->get('/book/edit', '/var/www/sites/admin/private/modals/books/edit_book.php', false);
$router->post('/book/update', '/var/www/sites/admin/private/scripts/update_book.php', false);
$router->get('/book/new', '/var/www/sites/admin/private/pages/books/new_book.php', true);
$router->post('/book/new', '/var/www/sites/admin/private/scripts/insert_book.php', false);

$router->get('/genres', function () {
    echo AJAX::call('/genres/table', 'page-content');
}, true);
$router->get('/genres/table', '/var/www/sites/admin/private/pages/genres/genre_table.php', false);
$router->get('/genre/edit', '/var/www/sites/admin/private/modals/genres/edit_genre.php', false);
$router->post('/genre/update', '/var/www/sites/admin/private/scripts/update_genre.php', false);
$router->get('/genre/new', '/var/www/sites/admin/private/pages/genres/new_genre.php', true);
$router->post('/genre/new', '/var/www/sites/admin/private/scripts/insert_genre.php', false);
?>
<?php if ($router->isUI()): ?>

    <?php
    require_once '/var/www/shared/ui/admin_sidebar.php';
    require_once '/var/www/shared/api.php';
    require_once '/var/www/shared/ui/modal.php';
    ?>

    <!DOCTYPE html>
    <html>

    <head>
        <title>Admin Site</title>
        <link rel="stylesheet" href="/css/admin.css">

        <link
            rel="stylesheet"
            href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@200..800&display=swap" rel="stylesheet">
        <script src="https://unpkg.com/htmx.org@2.0.4"></script>
        <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
        <script defer src="/js/modal.js"></script>
        <script defer src="/js/edit_author_modal.js"></script>
        <script defer src="/js/edit_book_modal.js"></script>
        <script defer src="/js/edit_genre_modal.js"></script>
        <script defer src="/js/edit_user_modal.js"></script>
    </head>

    <body>

        <?php

        $sidebar = new BookstoreSidebar();
        $sidebar->render();

        $router->dispatch();

        $sidebar->close();
        echo ModalBuilder::build('modal');

        ?>

    </body>

    </html>
    <?php else: ?><?php $router->dispatch(); ?><?php endif ?>