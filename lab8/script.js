document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.delete-form').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const title = form.dataset.title;

            if (!confirm(`Видалити оголошення «${title}»?`)) {
                event.preventDefault();
            }
        });
    });
});
