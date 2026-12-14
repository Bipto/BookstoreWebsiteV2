<?php

require_once '/var/www/shared/ui/admin_sidebar.php';
require_once '/var/www/shared/router.php';
require_once '/var/www/shared/ajax.php';
require_once '/var/www/shared/api.php';
require_once '/var/www/shared/ui/carousel.php';
require_once '/var/www/shared/ui/table.php';
require_once '/var/www/shared/utils/text_utils.php';

$response = API::get('/books');

$headers = ['ID', 'Title', 'Authors', 'Price'];
$rows = [];

foreach ($response->getData() as $item) {
    $data[] = [];

    $bookId = $item['book_id'];

    $authorNames = [];
    foreach (json_decode($item['authors'], true) ?? [] as $author) {
        $authorNames[] = $author['name'] ?? 'Unknown author';
    }

    $rows[] = [
        'data' => [
            'id' => $item['book_id'],
            'title' => $item['title'],
            'authors' => implode(", ", $authorNames),
            'price' => $item['price']
        ],
        'action' => "openBookModal({$bookId});"
    ];
}

echo '<h2>Books</h2>';
$table = new Table($headers, $rows);

$table->setClass('table table-striped table-bordered');

echo $table->render();

?>

<script>
    function addGenre(select) {
        const id = select.value;

        if (!id) return;

        const option = select.options[select.selectedIndex];
        const name = option.dataset.name;
        const container = document.querySelector('.selected-genres');

        // Prevent duplicate genres
        if (container.querySelector(`[data-genre-id="${CSS.escape(id)}"]`)) {
            select.value = '';
            return;
        }

        // Remove empty message
        container.querySelector('.empty-genres')?.remove();

        // Create genre tag
        const tag = document.createElement('span');
        tag.className = 'genre-tag';
        tag.dataset.genreId = id;

        tag.innerHTML = `
        ${escapeHtml(name)}
        <button type="button"
                class="remove-genre"
                onclick="removeGenre(this)"
                aria-label="Remove ${escapeHtml(name)}">
            &times;
        </button>
        <input type="hidden"
               name="genres[]"
               value="${escapeHtml(id)}">
    `;

        container.appendChild(tag);

        // Reset dropdown
        select.value = '';
    }

    function removeGenre(button) {
        const container = document.querySelector('.selected-genres');

        // Remove the genre tag
        button.closest('.genre-tag').remove();

        // Show empty message if no genres remain
        if (!container.querySelector('.genre-tag')) {
            container.innerHTML = '<p class="empty-genres">No genres selected yet.</p>';
        }
    }

    function escapeHtml(value) {
        const div = document.createElement('div');
        div.textContent = value;
        return div.innerHTML;
    }
</script>