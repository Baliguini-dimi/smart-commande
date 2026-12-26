@extends('layouts.guest')
@section('title', 'Se connecter')
@section('content')
@isset($demoAccounts)
    <section class="mb-10 border-b-2 border-charbon pb-8">
        <p>Vous êtes dans la démonstration. Le restaurant et ses ventes sont fictifs, et tout revient à zéro après une pause. Choisissez un poste :</p>
        <div class="mt-5 grid grid-cols-2 gap-3">
            @foreach($demoAccounts as $label => $account)
                <form method="POST" action="{{ route('login') }}">@csrf
                    <input type="hidden" name="email" value="{{ $account }}@example.test"><input type="hidden" name="password" value="password">
                    <button class="btn-trait w-full">{{ $label }}</button>
                </form>
            @endforeach
        </div>
        @if($demoTable)<a class="btn-principal mt-3 w-full" href="{{ route('client.menu', [$demoTable->restaurant->slug, $demoTable->number, $demoTable->access_code]) }}">Commander comme un client, table 7</a>@endif
    </section>
@endisset
<form method="POST" action="{{ route('login') }}" class="space-y-5">@csrf
    <x-field name="email" label="Adresse e-mail" type="email" autocomplete="username" required :autofocus="! config('app.demo')"/>
    <x-field name="password" label="Mot de passe" type="password" autocomplete="current-password" required/>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <label class="flex min-h-[2.75rem] items-center gap-3"><input type="checkbox" name="remember" class="h-5 w-5 border-2 border-charbon text-bissap focus:ring-bissap">Rester connecté</label>
        @unless(config('app.demo'))<a class="py-2 font-semibold text-bissap underline" href="{{ route('password.request') }}">Mot de passe oublié</a>@endunless
    </div>
    <button class="btn-principal w-full">Se connecter</button>
</form>
@unless(config('app.demo'))
<p class="mt-8 border-t border-trait pt-5">Vous avez un restaurant ? <a class="font-semibold text-bissap underline" href="{{ route('register') }}">Ouvrir un compte</a></p>
@endunless
@endsection
