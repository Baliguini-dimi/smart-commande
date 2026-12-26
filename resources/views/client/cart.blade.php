<h2 class="pr-10 text-3xl">Votre commande</h2>
<p class="mt-3 text-cendre" x-show="!lines.length">Ajoutez un plat pour commencer.</p>

<form x-cloak x-show="lines.length" @submit.prevent="send()">
    <ul class="mt-3 divide-y divide-trait border-y-2 border-charbon">
        <template x-for="line in lines" :key="line.uid">
            <li class="py-3">
                <div class="flex justify-between gap-3 font-semibold"><span x-text="dishes[line.dish].name"></span><span class="whitespace-nowrap" x-text="money(priceOf(line.dish, line.options) * line.quantity)"></span></div>
                <p class="text-sm text-cendre" x-text="describe(line)"></p>
                <div class="mt-1 flex items-center gap-1">
                    <button type="button" class="-ml-3 flex h-11 w-11 items-center justify-center" @click="change(line, -1)" :aria-label="'Retirer un ' + dishes[line.dish].name"><x-icon name="moins" class="h-5 w-5"/></button>
                    <span class="w-6 text-center font-semibold" x-text="line.quantity"></span>
                    <button type="button" class="flex h-11 w-11 items-center justify-center" @click="change(line, 1)" :aria-label="'Ajouter un ' + dishes[line.dish].name"><x-icon name="plus" class="h-5 w-5"/></button>
                </div>
            </li>
        </template>
    </ul>

    @unless($table)
        <fieldset class="mt-5">
            <legend class="etiquette">Comment recevoir la commande</legend>
            <div class="flex gap-2">
                @if($restaurant->accepts_takeaway)<button type="button" class="filtre flex-1" :aria-pressed="(form.type === 'takeaway').toString()" @click="form.type = 'takeaway'">À emporter</button>@endif
                @if($restaurant->accepts_delivery)<button type="button" class="filtre flex-1" :aria-pressed="(form.type === 'delivery').toString()" @click="form.type = 'delivery'">Livraison</button>@endif
            </div>
        </fieldset>
        <div class="mt-4 space-y-4">
            <div><label class="etiquette" for="{{ $prefix }}-nom">Votre nom</label><input id="{{ $prefix }}-nom" class="champ" autocomplete="name" maxlength="80" required x-model="form.customer_name"></div>
            <div><label class="etiquette" for="{{ $prefix }}-tel">Téléphone</label><input id="{{ $prefix }}-tel" type="tel" class="champ" autocomplete="tel" maxlength="20" required x-model="form.customer_phone"></div>
            <template x-if="form.type === 'delivery'">
                <div class="space-y-4">
                    <div>
                        <label class="etiquette" for="{{ $prefix }}-zone">Zone de livraison</label>
                        <select id="{{ $prefix }}-zone" class="champ" required x-model="form.delivery_zone_id">
                            <option value="">Choisir</option>
                            <template x-for="zone in zones" :key="zone.id"><option :value="zone.id" x-text="zone.name + ', ' + money(zone.fee)" :selected="zone.id == form.delivery_zone_id"></option></template>
                        </select>
                    </div>
                    <div><label class="etiquette" for="{{ $prefix }}-adresse">Adresse et repères</label><input id="{{ $prefix }}-adresse" class="champ" maxlength="255" required placeholder="Rue, immeuble, pharmacie proche" x-model="form.delivery_address"></div>
                </div>
            </template>
        </div>
    @endunless

    <fieldset class="mt-5">
        <legend class="etiquette">Paiement</legend>
        <div class="flex flex-wrap gap-2">
            @foreach(App\Enums\PaymentMethod::cases() as $method)
                <button type="button" class="filtre" :aria-pressed="(form.payment_method === '{{ $method->value }}').toString()" @click="form.payment_method = '{{ $method->value }}'">{{ $method->label() }}</button>
            @endforeach
        </div>
    </fieldset>

    <label class="etiquette mt-5" for="{{ $prefix }}-note">Message au restaurant</label>
    <input id="{{ $prefix }}-note" class="champ" maxlength="300" x-model="form.client_note">

    <dl class="mt-5 space-y-1">
        <div class="flex justify-between" x-show="fee"><dt>Livraison</dt><dd x-text="money(fee)"></dd></div>
        <div class="flex items-baseline justify-between"><dt class="font-semibold">Total</dt><dd class="font-titre text-3xl font-bold text-bissap" x-text="money(total)"></dd></div>
    </dl>
    <p class="erreur" x-show="error" x-text="error" role="alert"></p>
    <button class="btn-principal mt-4 w-full text-lg" :disabled="sending" x-text="sending ? 'Envoi en cours' : 'Envoyer la commande'"></button>
</form>
