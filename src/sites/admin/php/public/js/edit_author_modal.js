function openAuthorModal(id) {
  console.log('openAuthorModal called:', id);

  const modal = new Modal('modal');
  modal.openModalWithFetch(
      '<h2>Edit Author</h2>', '/ajax/edit_author.php?id=' + id,
      '<button class="btn btn-primary" type="submit" id="update-author-button" form="edit-author-form">Save</button>');
}

document.addEventListener('submit', async function(e) {
  // Get the form that was submitted
  const form = e.target;

  // Only handle the edit author form
  if (form.id !== 'edit-author-form') return;

  e.preventDefault();

  const formData = new FormData(form);
  const message = document.getElementById('message');

  try {
    const response = await fetch(
        '/ajax/update_author.php', {method: 'POST', body: formData});

    if (!response.ok) {
      throw new Error('Server returned an error: ' + response.status);
    }

    const modal = new Modal('modal');
    modal.closeModal();
  } catch (error) {
    console.error(error);
  }
});

document.addEventListener('change', function(e) {
  if (e.target.id !== 'image') return;

  const imagePreview = document.getElementById('author-image-preview');
  const file = e.target.files[0];

  if (!file || !imagePreview) return;

  imagePreview.src = URL.createObjectURL(file);
});