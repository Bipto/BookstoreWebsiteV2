async function openGenreModal(id) {
  const modal = new Modal('modal');
  await modal.openModalWithFetch(
      '<h2>Edit Genre</h2>', '/genre/edit?id=' + id,
      '<button class="btn btn-primary" type="submit" id="update-genre-button" form="edit-genre-form">Save</button>');
}

document.addEventListener('submit', async function(e) {
  // Get the form that was submitted
  const form = e.target;

  // Only handle the edit author form
  if (form.id !== 'edit-genre-form') return;

  e.preventDefault();

  const formData = new FormData(form);
  const message = document.getElementById('message');

  try {
    const response =
        await fetch('/genre/update', {method: 'POST', body: formData});

    if (!response.ok) {
      throw new Error('Server returned an error: ' + response.status);
    }

    const modal = new Modal('modal');
    modal.closeModal();
  } catch (error) {
    console.error(error);
  }
});