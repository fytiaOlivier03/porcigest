<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('titre', 'PorciGest') – PorciGest</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
@auth
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="{{ route('dashboard') }}">
            <span class="brand-mark">
                <svg class="brand-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5.5 9 4 5l5 2.1A9 9 0 0 1 12 6.5c1.1 0 2.1.2 3 .6L20 5l-1.5 5a7.5 7.5 0 0 1 1 3.8 6 6 0 0 1-6 6H10a6 6 0 0 1-6-6A7.5 7.5 0 0 1 5.5 9Z"/><ellipse cx="12" cy="14" rx="3" ry="2"/><path d="M10.8 14v.1m2.4-.1v.1"/></svg>
            </span>
            PorciGest
        </a>

        <nav class="sidebar-nav" aria-label="Navigation principale">
            <a class="side-link {{ request()->routeIs('dashboard') ? 'side-link-active' : '' }}" href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>Tableau de bord</a>
            <a class="side-link {{ request()->routeIs('unites.*') ? 'side-link-active' : '' }}" href="{{ route('unites.index') }}" @if (request()->routeIs('unites.*')) aria-current="page" @endif>Unités de production</a>
            <a class="side-link {{ request()->routeIs('campagnes.*') ? 'side-link-active' : '' }}" href="{{ route('campagnes.index') }}" @if (request()->routeIs('campagnes.*')) aria-current="page" @endif>Campagnes</a>
            <a class="side-link {{ request()->routeIs('intrants.*') ? 'side-link-active' : '' }}" href="{{ route('intrants.index') }}" @if (request()->routeIs('intrants.*')) aria-current="page" @endif>Intrants et stocks</a>
            <a class="side-link {{ request()->routeIs('distributions.*') ? 'side-link-active' : '' }}" href="{{ route('distributions.index') }}" @if (request()->routeIs('distributions.*')) aria-current="page" @endif>Alimentation</a>
            <a class="side-link {{ request()->routeIs('activites.*') ? 'side-link-active' : '' }}" href="{{ route('activites.index') }}" @if (request()->routeIs('activites.*')) aria-current="page" @endif>Activités</a>
            @can('voir-finances')
                <a class="side-link {{ request()->routeIs('finance.*') ? 'side-link-active' : '' }}" href="{{ route('finance.index') }}" @if (request()->routeIs('finance.*')) aria-current="page" @endif>Finances</a>
            @endcan
            @can('gerer-utilisateurs')
                <a class="side-link {{ request()->routeIs('users.*') ? 'side-link-active' : '' }}" href="{{ route('users.index') }}" @if (request()->routeIs('users.*')) aria-current="page" @endif>Utilisateurs</a>
            @endcan
            <a class="side-link {{ request()->routeIs('notifications.*') ? 'side-link-active' : '' }}" href="{{ route('notifications.index') }}" @if (request()->routeIs('notifications.*')) aria-current="page" @endif>
                Notifications
                @if (auth()->user()->unreadNotifications()->count())
                    <span class="ml-auto rounded-full bg-amber-400 px-2 py-0.5 text-xs font-bold text-brand-900">{{ auth()->user()->unreadNotifications()->count() }}</span>
                @endif
            </a>
        </nav>

        <div class="sidebar-user">
            <div class="mb-3">
                <div class="text-sm font-semibold text-white">{{ auth()->user()->name }}</div>
                <div class="mt-0.5 text-xs capitalize text-white/60">{{ auth()->user()->role }}</div>
            </div>
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full border-white/20 bg-white/10 text-white hover:border-white/30 hover:bg-white/20">Déconnexion</button>
            </form>
        </div>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <div class="topbar-main">
                <a class="brand topbar-brand lg:hidden" href="{{ route('dashboard') }}">
                    <span class="brand-mark brand-mark-topbar">
                        <svg class="brand-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5.5 9 4 5l5 2.1A9 9 0 0 1 12 6.5c1.1 0 2.1.2 3 .6L20 5l-1.5 5a7.5 7.5 0 0 1 1 3.8 6 6 0 0 1-6 6H10a6 6 0 0 1-6-6A7.5 7.5 0 0 1 5.5 9Z"/><ellipse cx="12" cy="14" rx="3" ry="2"/><path d="M10.8 14v.1m2.4-.1v.1"/></svg>
                    </span>
                    PorciGest
                </a>
                <div class="topbar-context">
                    <span class="topbar-context-label">Exploitation</span>
                    <span class="topbar-context-name">{{ auth()->user()->exploitation->nom }}</span>
                </div>
                <form method="post" action="{{ route('logout') }}" class="lg:hidden">
                    @csrf
                    <button type="submit" class="button-quiet button-quiet-compact">Déconnexion</button>
                </form>
            </div>
            <nav class="mobile-nav" aria-label="Navigation mobile">
                <a href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>Tableau de bord</a>
                <a href="{{ route('unites.index') }}" @if (request()->routeIs('unites.*')) aria-current="page" @endif>Unités</a>
                <a href="{{ route('campagnes.index') }}" @if (request()->routeIs('campagnes.*')) aria-current="page" @endif>Campagnes</a>
                <a href="{{ route('intrants.index') }}" @if (request()->routeIs('intrants.*')) aria-current="page" @endif>Stocks</a>
                <a href="{{ route('distributions.index') }}" @if (request()->routeIs('distributions.*')) aria-current="page" @endif>Alimentation</a>
                <a href="{{ route('activites.index') }}" @if (request()->routeIs('activites.*')) aria-current="page" @endif>Activités</a>
                @can('voir-finances')
                    <a href="{{ route('finance.index') }}" @if (request()->routeIs('finance.*')) aria-current="page" @endif>Finances</a>
                @endcan
                @can('gerer-utilisateurs')
                    <a href="{{ route('users.index') }}" @if (request()->routeIs('users.*')) aria-current="page" @endif>Utilisateurs</a>
                @endcan
                <a href="{{ route('notifications.index') }}" @if (request()->routeIs('notifications.*')) aria-current="page" @endif>Notifications</a>
            </nav>
        </header>

        <main class="content">
            @if (session('succes')) <p class="ok" role="status">{{ session('succes') }}</p> @endif
            @if ($errors->any())
                <div class="ko" role="alert">
                    <p class="mb-2 font-semibold text-red-900">Vérifiez les informations saisies.</p>
                    <ul class="m-0 list-inside list-disc space-y-1">@foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach</ul>
                </div>
            @endif
            @yield('contenu')
        </main>
    </div>
</div>
@else
<main class="min-h-screen">
    @yield('contenu')
</main>
@endauth
</body>
</html>
