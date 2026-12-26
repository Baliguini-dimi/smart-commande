const header = document.querySelector('[data-entete]');
const shrink = () => header?.classList.toggle('est-reduit', window.scrollY > 40);
shrink();
window.addEventListener('scroll', shrink, { passive: true });

// Gallery filters
document.querySelectorAll('[data-galerie]').forEach((gallery) => {
    const buttons = gallery.querySelectorAll('[data-filtre]');
    buttons.forEach((button) => button.addEventListener('click', () => {
        buttons.forEach((other) => other.setAttribute('aria-pressed', String(other === button)));
        gallery.querySelectorAll('[data-groupe]').forEach((item) => {
            item.hidden = button.dataset.filtre !== '' && item.dataset.groupe !== button.dataset.filtre;
        });
    }));
});

// Motion is a bonus: skipped when the phone asks for less movement or less data.
const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const saveData = navigator.connection?.saveData || /2g/.test(navigator.connection?.effectiveType ?? '');

if (!calm && !saveData) {
    window.addEventListener('load', () => import('./motion').then(({ animate }) => animate()));
}
