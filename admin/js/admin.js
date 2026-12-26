// Open and close the menu on small screens
const toggle = document.getElementById('sidebarToggle');
const setMenu = open => {
    document.body.classList.toggle('nav-open', open);
    toggle.setAttribute('aria-expanded', open);
};
toggle.addEventListener('click', () => setMenu(!document.body.classList.contains('nav-open')));
document.querySelector('.admin-scrim').addEventListener('click', () => setMenu(false));
document.addEventListener('keydown', event => {
    if (event.key === 'Escape') setMenu(false);
});
