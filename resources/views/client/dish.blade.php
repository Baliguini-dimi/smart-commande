<dialog x-ref="dish" class="feuille" aria-labelledby="plat-nom" @close="current = null">
    <template x-if="current">
        <form method="dialog" @submit.prevent="add()">
            <button type="button" class="absolute right-2 top-2 z-10 flex h-11 w-11 items-center justify-center rounded-full bg-blanc" @click="$refs.dish.close()" aria-label="Fermer"><x-icon name="croix"/></button>
            <template x-if="current.image"><img :src="current.image" alt="" class="h-56 w-full object-cover"></template>
            <div class="p-5">
                <h2 id="plat-nom" class="pr-10 text-3xl" x-text="current.name"></h2>
                <p class="mt-2 text-cendre" x-text="current.description"></p>

                <template x-for="group in current.groups" :key="group.id">
                    <fieldset class="mt-5">
                        <legend class="font-semibold"><span x-text="group.name"></span> <span class="font-normal text-cendre" x-text="group.min ? '(obligatoire)' : (group.max > 1 ? '(' + group.max + ' au plus)' : '(facultatif)')"></span></legend>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <template x-for="option in group.options" :key="option.id">
                                <button type="button" class="filtre" :aria-pressed="choice.options.includes(option.id).toString()" @click="toggle(group, option.id)">
                                    <span x-text="option.name"></span><span x-show="option.extra_price" x-text="' + ' + money(option.extra_price)"></span>
                                </button>
                            </template>
                        </div>
                    </fieldset>
                </template>

                <label class="etiquette mt-5" for="plat-note">Remarque pour la cuisine</label>
                <input id="plat-note" class="champ" maxlength="200" placeholder="Sans oignon, bien cuit" x-model="choice.note">

                <div class="mt-6 flex items-center gap-4">
                    <div class="flex items-center border-2 border-charbon">
                        <button type="button" class="flex h-11 w-11 items-center justify-center" @click="choice.quantity = Math.max(1, choice.quantity - 1)" aria-label="Moins"><x-icon name="moins" class="h-5 w-5"/></button>
                        <span class="w-8 text-center text-lg font-semibold" x-text="choice.quantity" aria-live="polite"></span>
                        <button type="button" class="flex h-11 w-11 items-center justify-center" @click="choice.quantity = Math.min(20, choice.quantity + 1)" aria-label="Plus"><x-icon name="plus" class="h-5 w-5"/></button>
                    </div>
                    <button class="btn-principal flex-1" :disabled="!choiceReady"><span>Ajouter</span><span x-text="money(choicePrice)"></span></button>
                </div>
            </div>
        </form>
    </template>
</dialog>
