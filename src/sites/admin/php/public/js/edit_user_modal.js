async function openUserModal(id) {
  const modal = new Modal('modal');
  await modal.openModalWithFetch(
      '<h2>Edit User</h2>', '/user/edit?id=' + id,
      '<button class="btn btn-primary" type="submit" id="update-book-button" form="edit-book-form">Save</button>');
}

document.addEventListener('submit', async function(e) {
  // Get the form that was submitted
  // const form = e.target;

  // Only handle the edit author form
  // if (form.id !== 'edit-book-form') return;

  // e.preventDefault();

  // const formData = new FormData(form);
  // const message = document.getElementById('message');

  // try {
  //   const response =
  //       await fetch('/book/update', {method: 'POST', body: formData});

  //  if (!response.ok) {
  //    throw new Error('Server returned an error: ' + response.status);
  //  }

  //  const modal = new Modal('modal');
  //  modal.closeModal();
  //} catch (error) {
  //  console.error(error);
  //}
})