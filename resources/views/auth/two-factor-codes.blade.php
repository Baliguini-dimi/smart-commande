@extends('layouts.guest')
@section('title', 'Vos codes de secours')
@section('intro', 'Chacun sert une seule fois, si vous perdez votre téléphone. Notez-les maintenant : ils ne seront plus affichés.')
@section('content')
<ul class="grid grid-cols-2 gap-2 border-2 border-charbon p-4 text-lg font-semibold">@foreach($codes as $code)<li>{{ $code }}</li>@endforeach</ul>
<div class="mt-6 flex flex-wrap gap-3"><a class="btn-principal" href="{{ route('dashboard') }}">C'est noté, continuer</a><button type="button" class="btn-trait" data-imprimer>Imprimer</button></div>
@endsection
