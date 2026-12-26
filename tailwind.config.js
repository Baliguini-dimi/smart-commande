import forms from '@tailwindcss/forms';

const token = (name) => `rgb(var(--${name}) / <alpha-value>)`;

/** Values live in resources/css/tokens.css. */
/** @type {import('tailwindcss').Config} */
export default {
    content: ['./resources/views/**/*.blade.php', './resources/js/**/*.js', './app/**/*.php'],
    // Written as etat-{{ $order->status }} in the views, so the scan cannot see them.
    safelist: ['etat-pending', 'etat-preparing', 'etat-ready', 'etat-served', 'etat-cancelled'],
    theme: {
        colors: {
            transparent: 'transparent',
            current: 'currentColor',
            bissap: { DEFAULT: token('bissap'), fonce: token('bissap-fonce') },
            banane: token('banane'),
            charbon: token('charbon'),
            cendre: token('cendre'),
            trait: token('trait'),
            brume: token('brume'),
            blanc: token('blanc'),
            feuille: token('feuille'),
            piment: token('piment'),
        },
        fontFamily: { titre: 'var(--font-titre)', texte: 'var(--font-texte)' },
        borderRadius: { none: '0', DEFAULT: 'var(--rayon)', full: '9999px' },
        boxShadow: { none: 'none' },
        extend: { spacing: { section: 'var(--section)' } },
    },
    plugins: [forms],
};
