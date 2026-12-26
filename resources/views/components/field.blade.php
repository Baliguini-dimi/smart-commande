@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null])
@php $id = $attributes->get('id', 'champ-'.$name); $error = $errors->first($name); @endphp
<div class="{{ $attributes->get('class') }}">
    <label class="etiquette" for="{{ $id }}">{{ $label }}</label>
    @if($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" class="champ" @if($error) aria-invalid="true" aria-describedby="{{ $id }}-erreur" @endif {{ $attributes->except(['class', 'id']) }}>{{ old($name, $value) }}</textarea>
    @elseif($type === 'select')
        <select id="{{ $id }}" name="{{ $name }}" class="champ" @if($error) aria-invalid="true" aria-describedby="{{ $id }}-erreur" @endif {{ $attributes->except(['class', 'id']) }}>{{ $slot }}</select>
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" @unless(in_array($type, ['password', 'file'])) value="{{ old($name, $value) }}" @endunless class="champ" @if($error) aria-invalid="true" aria-describedby="{{ $id }}-erreur" @endif {{ $attributes->except(['class', 'id']) }}>
    @endif
    @if($hint)<p class="mt-1 text-sm text-cendre">{{ $hint }}</p>@endif
    @if($error)<p class="erreur" id="{{ $id }}-erreur">{{ $error }}</p>@endif
</div>
