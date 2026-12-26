@extends('layouts.base')
@section('body')
<div class="min-h-screen lg:grid lg:grid-cols-[1fr_1.1fr]">
    <aside class="flex items-center bg-bissap px-6 py-6 text-blanc lg:flex-col lg:items-start lg:justify-between lg:p-14">
        <a href="{{ route('home') }}"><img src="/brand/logo-light.svg" alt="Au Grin, accueil" width="223" height="120" class="h-16 w-auto lg:h-28"></a>
        <p class="hidden max-w-sm font-titre text-4xl font-bold leading-tight lg:block">Les commandes, la cuisine et la caisse au même endroit.</p>
    </aside>
    <main id="contenu" class="mx-auto flex w-full max-w-md flex-col justify-center px-5 py-10">
        <h1 class="text-4xl">@yield('title')</h1>
        @hasSection('intro')<p class="mt-3 text-cendre">@yield('intro')</p>@endif
        @if(session('status'))<p class="mt-5 border-l-4 border-feuille bg-brume p-3 font-semibold" role="status">{{ session('status') === 'verification-link-sent' ? 'Un nouveau lien vient de partir. Pensez à regarder dans les courriers indésirables.' : session('status') }}</p>@endif
        <div class="mt-7">@yield('content')</div>
    </main>
</div>
@endsection
