<?php

require_once '/var/www/shared/api.php';
require_once '/var/www/shared/utils/file_utils.php';
require_once '/var/www/shared/ui/ui.php';
require_once '/var/www/sites/admin/private/forms/author_form.php';

?>


<?= AuthorForm::build(
    "",
    null,
    "",
    "",
    [
        [
            'text' => 'Create',
            'id' => 'create-author-button'
        ]
    ],
    'Create a new author'
);
?>

<script>
    const btn = document.getElementById('create-author-button');
    btn.addEventListener('click', async () => {

        const form = document.getElementById('edit-author-form');
        if (!form.reportValidity()) {
            return;
        }

        const formData = new FormData(form);

        try {
            const response = await fetch("/author/new", {
                method: "POST",
                body: formData
            });

            if (!response.ok) {
                throw new Error(`HTTP error: ${response.status}`);
            }

            const result = await response.text();
            alert("Author created");

        } catch (error) {
            alert("Failed to create author: " + error);
        }
    });
</script>