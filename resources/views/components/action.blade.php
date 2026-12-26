@props(['to', 'method' => 'PATCH', 'confirm' => null, 'fields' => []])
<form method="POST" action="{{ $to }}" @if($confirm) data-confirmer="{{ $confirm }}" @endif>
    @csrf @method($method)
    @foreach($fields as $name => $value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endforeach
    <button {{ $attributes->merge(['class' => 'btn-trait btn-petit']) }}>{{ $slot }}</button>
</form>
