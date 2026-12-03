async function openBookModal(id) {
  const modal = new Modal('modal');
  await modal.openModalWithFetch(
      '<h2>Edit Book</h2>', '/ajax/edit_book.php?id=' + id,
      '<button class="btn btn-primary" type="submit" id="update-book-button" form="edit-book-form">Save</button>');
}

document.addEventListener('submit', async function(e) {
  // Get the form that was submitted
  const form = e.target;

  // Only handle the edit author form
  if (form.id !== 'edit-book-form') return;

  e.preventDefault();

  const formData = new FormData(form);
  const message = document.getElementById('message');

  try {
    const response =
        await fetch('/ajax/update_book.php', {method: 'POST', body: formData});

    if (!response.ok) {
      throw new Error('Server returned an error: ' + response.status);
    }

    const modal = new Modal('modal');
    modal.closeModal();
  } catch (error) {
    console.error(error);
  }
});

document.addEventListener('alpine:init', () => {
  Alpine.data(
      'genreSelector',
      (initialGenres) => ({
        selectedGenres: initialGenres,

        addGenre(select) {
          const option = select.options[select.selectedIndex];
          const id = select.value;

          if (!id) return;

          if (!this.selectedGenres.some(g => g.id === id)) {
            this.selectedGenres.push({id: id, name: option.dataset.name});
          }

          select.value = '';
        },

        removeGenre(id) {
          this.selectedGenres =
              this.selectedGenres.filter(genre => genre.id !== id);
        }
      }));
});