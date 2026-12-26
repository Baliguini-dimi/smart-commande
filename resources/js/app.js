import Alpine from 'alpinejs';
import cart from './cart';
import track from './track';
import panel from './panel';

// Page data is written as JSON in the page, so no inline script is needed.
const read = (id) => JSON.parse(document.getElementById(id).textContent);

Alpine.data('cart', () => cart(read('donnees')));
Alpine.data('track', () => track(read('donnees')));
panel(Alpine);

if ('serviceWorker' in navigator) window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js'));

window.Alpine = Alpine;
Alpine.start();

// <form data-confirmer="..."> asks before sending, then blocks double clicks.
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form.dataset.confirmer && !window.confirm(form.dataset.confirmer)) { event.preventDefault(); return; }
    if (form.method === 'post' && !event.defaultPrevented) {
        setTimeout(() => form.querySelectorAll('button:not([type="button"])').forEach((button) => { button.disabled = true; }));
    }
});
window.addEventListener('pageshow', (event) => {
    if (event.persisted) document.querySelectorAll('form button:disabled').forEach((button) => { button.disabled = false; });
});
