// Demande de confirmation avant les actions sensibles (pas de JS inline : interdit par la CSP)
document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (e) => {
        if (!window.confirm(form.dataset.confirm)) e.preventDefault();
    });
});
