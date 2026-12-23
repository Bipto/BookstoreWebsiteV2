<?php

require_once '/var/www/shared/api.php';
require_once '/var/www/shared/utils/file_utils.php';
require_once '/var/www/shared/ui/ui.php';
require_once '/var/www/sites/admin/private/forms/user_form.php';

?>

<?= UserForm::build(
    null,
    '',
    '',
    '',
    false,
    [
        [
            'text' => 'Create',
            'id' => 'create-user-button'
        ]
    ],
    'Create a new user'
); ?>

<script>
    const btn = document.getElementById('create-user-button');
    btn.addEventListener('click', async () => {
        console.log("Button clicked!")

        const form = document.getElementById('edit-user-form');
        if (!form.reportValidity()) {
            return;
        }

        const formData = new FormData(form);

        try {
            const response = await fetch("/user/new", {
                method: "POST",
                body: formData
            });

            if (!response.ok) {
                throw new Error(`HTTP error: ${response.status}`);
            }

            const result = await response.text();
            alert("User created");

        } catch (error) {
            alert("Failed to create book: " + error);
        }
    });
</script>