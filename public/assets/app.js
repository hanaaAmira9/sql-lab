document.querySelectorAll('input, select').forEach((field) => {
    field.addEventListener('change', () => field.closest('form')?.setAttribute('data-dirty', 'true'));
});

document.querySelectorAll('.mode-button').forEach((button) => {
    button.addEventListener('click', () => {
        document.body.classList.add('mode-changing');
    });
});
