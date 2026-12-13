<?php

require_once '/var/www/shared/router.php';
require_once '/var/www/shared/ajax.php';

session_start();

$router = new Router();

$router->get('/', function () {
    echo AJAX::call("/home-page", 'page-content');
}, true);

//sections
$router->get('/home-page', '/var/www/sites/main/private/pages/main.php', false);
$router->get('/explore/book-grid', '/var/www/sites/main/private/pages/sections/view_book_grid.php', false);
$router->get('/book/book-info', '/var/www/sites/main/private/pages/sections/view_book_info.php', false);
$router->get('/book/book-modal', '/var/www/sites/main/private/pages/sections/view_book_modal.php', false);
$router->get('/author/author-info', '/var/www/sites/main/private/pages/sections/view_author.php', false);
$router->get('/genre/genre-info', '/var/www/sites/main/private/pages/sections/view_genre.php', false);

$router->get('/explore', '/var/www/sites/main/private/pages/explore.php', true);
$router->get('/categories', '/var/www/sites/main/private/pages/categories.php', true);
$router->get('/about', '/var/www/sites/main/private/pages/about.php', true);
$router->get('/contact', '/var/www/sites/main/private/pages/contact.php', true);

$router->get('/book/{book_id}', function ($id) {
    echo AJAX::call("/book/book-info?id={$id}", 'page-content');
}, true);

$router->get('/author/{author_id}', function ($id) {
    echo AJAX::call("/author/author-info?id={$id}", 'page-content');
}, true);

$router->get('/genre/{genre_id}', function ($id) {
    echo AJAX::call("/genre/genre-info?id={$id}", 'page-content');
}, true);

$router->get('/login', '/var/www/sites/main/private/pages/login.php', true);
$router->get('/create_account', '/var/www/sites/main/private/pages/create_account.php', true);
$router->get('/logout', '/var/www/sites/main/private/utils/handle_logout.php', true);
$router->get('/checkout', '/var/www/sites/main/private/pages/checkout.php', true);

$router->get('/cart', '/var/www/sites/main/private/pages/sections/view_cart.php', false);

$router->post('/login', '/var/www/sites/main/private/utils/handle_login.php', false);
$router->post('/create_account', '/var/www/sites/main/private/utils/handle_registration.php', false);
$router->post('/cart', '/var/www/sites/main/private/scripts/add_book_to_cart.php', false);
$router->delete('/cart', '/var/www/sites/main/private/scripts/remove_item_from_cart.php', false);

?>

<?php if ($router->isUI()): ?>
    <!DOCTYPE html>
    <html>

    <head>
        <meta charset="UTF-8">
        <title>Selby Bookstore</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="stylesheet" href="/css/main.css">

        <link
            rel="stylesheet"
            href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@200..800&display=swap" rel="stylesheet">
        <script src="https://unpkg.com/htmx.org@2.0.4"></script>
        <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
        <script src="/js/cart.js"></script>
        <script src="/js/carousel.js"></script>
    </head>

    <body>
        <?php

        require_once '/var/www/shared/menubar.php';
        require_once '/var/www/shared/api.php';
        require_once '/var/www/shared/ui/carousel.php';

        $links = [
            [
                'Home' => '/',
                'Explore' => '/explore',
                'Categories' => '/categories',
                'About' => '/about',
                'Contact' => '/contact'
            ]
        ];

        $email = $_SESSION['email'] ?? '';
        $email = urlencode($email);

        $cartCount = 0;

        $url = "/cart?email={$email}";
        $response = API::get($url);
        if (!$response->hasError()) {
            $data = $response->getData();
            $cartCount = count($data);
        }

        $menubar = new Menubar($links, $cartCount);
        echo $menubar->build();

        $router->dispatch();

        ?>
    </body>

    </html>
<?php else: ?>
    <?php $router->dispatch(); ?>
<?php endif ?>