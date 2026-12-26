@php $suffix = $dish?->id ?? 'nouveau-'.$category->id; @endphp
<form method="POST" enctype="multipart/form-data" action="{{ $dish ? route('gerant.dishes.update', $dish) : route('gerant.categories.dishes.store', $category) }}" class="space-y-4">@csrf @if($dish)@method('PUT')@endif
    <x-field name="name" :id="'nom-'.$suffix" label="Nom du plat" :value="$dish?->name" required maxlength="150"/>
    <x-field name="price" :id="'prix-'.$suffix" label="Prix (FCFA)" type="number" min="0" inputmode="numeric" :value="$dish ? (int) $dish->price : null" required/>
    <x-field name="description" :id="'desc-'.$suffix" label="Description (facultatif)" type="textarea" rows="2" :value="$dish?->description" maxlength="500"/>
    <x-field name="image" :id="'image-'.$suffix" label="Photo" type="file" accept="image/jpeg,image/png,image/webp" hint="5 Mo au plus. Elle est allégée automatiquement."/>
    <label class="flex min-h-[2.75rem] items-center gap-3"><input type="checkbox" name="is_featured" value="1" class="h-5 w-5 border-2 border-charbon text-bissap focus:ring-bissap" @checked($dish?->is_featured)>Mettre en avant sur la page du restaurant</label>
    <button class="btn-principal w-full">{{ $dish ? 'Enregistrer' : 'Ajouter le plat' }}</button>
</form>
