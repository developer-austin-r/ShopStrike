document.querySelector('form[role="search"] input')?.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') event.target.blur();
});
