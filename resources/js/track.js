import { postJson } from './helpers';

export default (config) => ({
    status: config.status,
    payment: config.payment,
    paying: false,
    error: '',
    offline: false,
    timer: null,

    init() {
        document.addEventListener('visibilitychange', () => this.plan());
        this.plan();
    },
    get finished() {
        return (this.status === 'served' && this.payment !== 'pending') || this.status === 'cancelled';
    },
    // No request while the phone is in the pocket: saves battery and data.
    plan() {
        clearTimeout(this.timer);
        if (!document.hidden && !this.finished) this.timer = setTimeout(() => this.refresh(), 12000);
    },
    async refresh() {
        try {
            const data = await (await fetch(config.statusUrl, { headers: { Accept: 'application/json' } })).json();
            this.status = data.status ?? this.status;
            this.payment = data.payment ?? this.payment;
            this.offline = false;
        } catch {
            this.offline = true;
        }
        this.plan();
    },
    reached(step) {
        const steps = ['pending', 'preparing', 'ready', 'served'];
        return steps.indexOf(this.status) >= steps.indexOf(step);
    },
    async pay() {
        this.paying = true;
        const result = await postJson(config.payUrl, {});
        if (result.ok && result.data.payment_url) { window.location.href = result.data.payment_url; return; }
        this.paying = false;
        this.error = result.message;
    },
});
