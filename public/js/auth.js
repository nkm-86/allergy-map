document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    const input = document.getElementById(button.getAttribute('aria-controls'));
    const showLabel = button.getAttribute('aria-label');
    button.hidden = false;
    button.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.textContent = show ? '隠す' : '表示';
        button.setAttribute('aria-label', show ? showLabel.replace('表示', '隠す') : showLabel);
    });
});

window.addEventListener('pageshow', (event) => {
    if (event.persisted) location.reload();
});
