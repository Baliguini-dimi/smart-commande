import { postJson } from './helpers';

/** Screens of the team: they stay up to date without reloading the page. */
export default (Alpine) => {
    Alpine.data('live', (seconds = 15) => ({
        lost: false,
        init() {
            this.timer = setInterval(() => this.refresh(), seconds * 1000);
            document.addEventListener('visibilitychange', () => { if (!document.hidden) this.refresh(); });
        },
        destroy() { clearInterval(this.timer); },
        async refresh() {
            // Never replace the page under someone's fingers.
            const busy = document.querySelector('dialog[open]') || this.$el.contains(document.activeElement) && /INPUT|SELECT|TEXTAREA/.test(document.activeElement.tagName);
            if (document.hidden || busy) return;
            try {
                const response = await fetch(window.location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                if (!response.ok || response.redirected) throw new Error('refresh');
                const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                const fresh = page.getElementById(this.$el.id);
                if (!fresh) return;
                const before = Number(this.$el.dataset.dernier ?? 0);
                const after = Number(fresh.dataset.dernier ?? 0);
                if (fresh.innerHTML !== this.source) {
                    this.source = fresh.innerHTML;
                    this.$el.innerHTML = fresh.innerHTML;
                    this.$el.dataset.dernier = after;
                }
                if (after > before) this.ring();
                this.lost = false;
            } catch { this.lost = true; }
            document.getElementById('hors-ligne')?.toggleAttribute('hidden', !this.lost);
        },
        // Two short notes made by the browser: no sound file to download.
        ring() {
            try {
                const audio = new AudioContext();
                [660, 880].forEach((frequency, index) => {
                    const note = audio.createOscillator();
                    const volume = audio.createGain();
                    note.frequency.value = frequency;
                    volume.gain.setValueAtTime(0.25, audio.currentTime + index * 0.18);
                    volume.gain.exponentialRampToValueAtTime(0.001, audio.currentTime + index * 0.18 + 0.3);
                    note.connect(volume).connect(audio.destination);
                    note.start(audio.currentTime + index * 0.18);
                    note.stop(audio.currentTime + index * 0.18 + 0.3);
                });
            } catch { /* sound is blocked until the first tap */ }
        },
    }));
    Alpine.data('abonnement', () => ({
        busy: false,
        error: '',
        months: 1,
        method: 'wave',
        async subscribe(plan) {
            this.busy = true;
            const { base } = JSON.parse(document.getElementById('donnees').textContent);
            const result = await postJson(`${base}/${plan}`, { months: this.months, method: this.method });
            if (result.ok && result.data.payment_url) { window.location.href = result.data.payment_url; return; }
            this.busy = false;
            this.error = result.message;
        },
    }));
    Alpine.data('choices', () => ({ rows: [{}, {}] }));
};

document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-ouvrir]');
    if (opener) document.getElementById(opener.dataset.ouvrir)?.showModal();
    if (event.target.closest('[data-fermer]')) event.target.closest('dialog')?.close();
    if (event.target.closest('[data-imprimer]')) window.print();
});
document.addEventListener('change', (event) => {
    if (event.target.matches('[data-envoi-auto]')) event.target.form.requestSubmit();
});
