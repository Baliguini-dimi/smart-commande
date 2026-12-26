// A plain no-break space: the narrow one used by browsers in French is too thin to read in Barlow.
export const money = (amount) => `${new Intl.NumberFormat('fr-FR').format(amount).replace(/\u202f/g, '\u00a0')}\u00a0F`;

/** Always resolves, with a sentence the person can act on when something fails. */
export async function postJson(url, body, method = 'POST') {
    try {
        const response = await fetch(url, {
            method,
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify(body),
        });
        const data = await response.json().catch(() => ({}));
        const messages = {
            419: 'La page est restée ouverte trop longtemps. Rechargez-la, votre panier est gardé.',
            429: 'Trop de demandes en peu de temps. Réessayez dans une minute.',
        };
        const firstError = Object.values(data.errors ?? {})[0]?.[0];
        return {
            ok: response.ok,
            status: response.status,
            data,
            message: messages[response.status] ?? firstError ?? data.message ?? 'Une erreur est survenue. Réessayez.',
        };
    } catch {
        return { ok: false, status: 0, data: {}, message: 'Pas de connexion. Vérifiez votre réseau puis réessayez.' };
    }
}
