import { money, postJson } from './helpers';

/** Shared by the customer menu and the order screen of the team. */
export default (config) => ({
    dishes: config.dishes,
    zones: config.zones ?? [],
    remote: config.remote ?? false,
    lines: [],
    search: '',
    current: null,
    choice: null,
    sending: false,
    error: '',
    notice: '',
    form: {
        type: config.types?.[0] ?? null,
        payment_method: 'cash',
        client_note: '',
        customer_name: '',
        customer_phone: '',
        delivery_zone_id: '',
        delivery_address: '',
        table_id: '',
    },
    money,

    init() {
        this.restore();
        this.$watch('lines', () => this.store());
    },

    // The cart survives a lost connection or a closed tab.
    restore() {
        if (!config.storageName) return;
        try {
            const saved = JSON.parse(localStorage.getItem(config.storageName) ?? '[]');
            this.lines = saved.filter((line) => this.dishes[line.dish]
                && line.options.every((id) => this.optionOf(line.dish, id)));
        } catch { /* private mode or damaged data: start empty */ }
    },
    store() {
        if (!config.storageName) return;
        try { localStorage.setItem(config.storageName, JSON.stringify(this.lines)); } catch { /* storage full or blocked */ }
    },

    optionOf(dishId, optionId) {
        return this.dishes[dishId].groups.flatMap((group) => group.options).find((option) => option.id === optionId);
    },
    matches(name) {
        const plain = (text) => text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
        return plain(name).includes(plain(this.search.trim()));
    },

    choose(id) {
        this.current = this.dishes[id];
        this.choice = { quantity: 1, note: '', options: [] };
        this.$refs.dish.showModal();
    },
    toggle(group, id) {
        const picked = this.choice.options;
        if (picked.includes(id)) {
            this.choice.options = picked.filter((option) => option !== id);
            return;
        }
        const others = group.options.map((option) => option.id).filter((option) => picked.includes(option));
        const kept = group.max === 1 ? picked.filter((option) => !others.includes(option)) : picked;
        if (group.max === 1 || others.length < group.max) this.choice.options = [...kept, id];
    },
    get choiceReady() {
        return this.current?.groups.every((group) => group.options
            .filter((option) => this.choice.options.includes(option.id)).length >= group.min) ?? false;
    },
    get choicePrice() {
        return this.current ? this.priceOf(this.current.id, this.choice.options) * this.choice.quantity : 0;
    },
    priceOf(dishId, options) {
        return this.dishes[dishId].price + options.reduce((sum, id) => sum + this.optionOf(dishId, id).extra_price, 0);
    },
    add() {
        const options = [...this.choice.options].sort((a, b) => a - b);
        const note = this.choice.note.trim();
        const uid = [this.current.id, options.join('-'), note].join('|');
        const same = this.lines.find((line) => line.uid === uid);
        if (same) same.quantity = Math.min(20, same.quantity + this.choice.quantity);
        else this.lines.push({ uid, dish: this.current.id, options, note, quantity: this.choice.quantity });
        this.lines = [...this.lines];
        this.$refs.dish.close();
    },
    change(line, step) {
        line.quantity = Math.min(20, line.quantity + step);
        this.lines = this.lines.filter((item) => item.quantity > 0);
    },

    get count() { return this.lines.reduce((sum, line) => sum + line.quantity, 0); },
    countOf(id) { return this.lines.filter((line) => line.dish === id).reduce((sum, line) => sum + line.quantity, 0); },
    get subtotal() { return this.lines.reduce((sum, line) => sum + this.priceOf(line.dish, line.options) * line.quantity, 0); },
    get fee() {
        if (this.form.type !== 'delivery') return 0;
        return this.zones.find((zone) => zone.id === Number(this.form.delivery_zone_id))?.fee ?? 0;
    },
    get total() { return this.subtotal + this.fee; },
    describe(line) {
        return [...line.options.map((id) => this.optionOf(line.dish, id).name), line.note].filter(Boolean).join(', ');
    },

    async send() {
        this.sending = true;
        this.error = '';
        const payload = {
            ...Object.fromEntries(Object.entries(this.form).filter(([, value]) => value !== '' && value !== null)),
            items: this.lines.map((line) => ({ dish_id: line.dish, quantity: line.quantity, note: line.note || null, options: line.options })),
        };
        const result = await postJson(config.orderUrl, payload);
        this.sending = false;
        if (!result.ok) { this.error = result.message; return; }
        this.lines = [];
        this.store();
        window.location.href = result.data.track_url ?? config.doneUrl;
    },
    async call() {
        const result = await postJson(config.callUrl, {});
        this.notice = result.message;
        setTimeout(() => { this.notice = ''; }, 6000);
    },
});
