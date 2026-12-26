@props(['id', 'title'])
<dialog id="{{ $id }}" class="feuille" aria-labelledby="{{ $id }}-titre">
    <button type="button" class="absolute right-2 top-2 flex h-11 w-11 items-center justify-center" data-fermer aria-label="Fermer"><x-icon name="croix"/></button>
    <div class="p-5"><h2 id="{{ $id }}-titre" class="pr-10 text-2xl">{{ $title }}</h2><div class="mt-4">{{ $slot }}</div></div>
</dialog>
