<?php

require_once '/var/www/shared/api.php';
require_once '/var/www/shared/utils/file_utils.php';
require_once '/var/www/shared/ui/ui.php';
require_once '/var/www/sites/admin/private/forms/genre_form.php';

?>


<?= GenreForm::build(
    null,
    "",
    "",
    [
        [
            'text' => 'Create',
            'id' => 'create-genre-button'
        ]
    ],
    'Create a new genre'
);
?>

<script>
    const btn = document.getElementById('create-genre-button');
    btn.addEventListener('click', async () => {

        const form = document.getElementById('edit-genre-form');
        if (!form.reportValidity()) {
            return;
        }

        const formData = new FormData(form);

        try {
            const response = await fetch("/genre/new", {
                method: "POST",
                body: formData
            });

            if (!response.ok) {
                throw new Error(`HTTP error: ${response.status}`);
            }

            const result = await response.text();
            alert("Genre created");

        } catch (error) {
            alert("Failed to create genre: " + error);
        }
    });
</script>