// Show or hide the password in the field beside the button
document.querySelectorAll('[data-show-password]').forEach(button => {
    button.addEventListener('click', () => {
        const field = document.getElementById(button.dataset.showPassword);
        const show  = field.type === 'password';
        field.type  = show ? 'text' : 'password';
        button.textContent = show ? 'Hide' : 'Show';
        button.setAttribute('aria-label', (show ? 'Hide' : 'Show') + ' password');
    });
});
