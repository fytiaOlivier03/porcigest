<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="color-scheme" content="light dark">
    <title>@yield('titre', 'PorciGest') – PorciGest</title>
    <script>
        (() => {
            let preference = null;

            try {
                preference = window.localStorage.getItem('porcigest-theme');
            } catch (error) {
                console.warn('La préférence de thème ne peut pas être lue.', error);
            }

            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            document.documentElement.classList.toggle('dark', preference === 'dark' || (preference !== 'light' && prefersDark));
        })();
    </script>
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
            <a class="side-link {{ request()->routeIs('dashboard') ? 'side-link-active' : '' }}" href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                <svg class="icon side-link-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3v18h18M8 15l4-4 3 3 5-7"/></svg>
                <span>Tableau de bord</span>
            </a>
            <a class="side-link {{ request()->routeIs('unites.*') ? 'side-link-active' : '' }}" href="{{ route('unites.index') }}" @if (request()->routeIs('unites.*')) aria-current="page" @endif>
                <svg class="icon side-link-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-6 9 6v10H3z"/><path d="M9 20v-6h6v6M7 10h.01M17 10h.01"/></svg>
                <span>Unités de production</span>
            </a>
            <a class="side-link {{ request()->routeIs('campagnes.*') ? 'side-link-active' : '' }}" href="{{ route('campagnes.index') }}" @if (request()->routeIs('campagnes.*')) aria-current="page" @endif>
                <svg class="icon side-link-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18m-13 4h.01M12 14h.01M16 14h.01M8 17h.01M12 17h.01"/></svg>
                <span>Campagnes</span>
            </a>
            <a class="side-link {{ request()->routeIs('intrants.*') ? 'side-link-active' : '' }}" href="{{ route('intrants.index') }}" @if (request()->routeIs('intrants.*')) aria-current="page" @endif>
                <svg class="icon side-link-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 8 9 5 9-5m-18 0v9l9 5 9-5V8m-9 5v9"/></svg>
                <span>Intrants et stocks</span>
            </a>
            <a class="side-link {{ request()->routeIs('distributions.*') ? 'side-link-active' : '' }}" href="{{ route('distributions.index') }}" @if (request()->routeIs('distributions.*')) aria-current="page" @endif>
                <svg class="icon side-link-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22V8m0 4-5-3m5 7 5-3M12 8 9 4m3 4 3-4M7 9 5 6m12 9 2-3"/></svg>
                <span>Alimentation</span>
            </a>
            <a class="side-link {{ request()->routeIs('activites.*') ? 'side-link-active' : '' }}" href="{{ route('activites.index') }}" @if (request()->routeIs('activites.*')) aria-current="page" @endif>
                <svg class="icon side-link-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4.5V3h6v1.5M8 11l2 2 5-5m-7 9h8"/></svg>
                <span>Activités</span>
            </a>
            @can('voir-finances')
                <a class="side-link {{ request()->routeIs('finance.*') ? 'side-link-active' : '' }}" href="{{ route('finance.index') }}" @if (request()->routeIs('finance.*')) aria-current="page" @endif>
                    <svg class="icon side-link-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v18m5-13a4 4 0 0 0-4-3h-2a4 4 0 0 0 0 8h2a4 4 0 0 1 0 8h-2a4 4 0 0 1-4-3"/></svg>
                    <span>Finances</span>
                </a>
            @endcan
            @can('gerer-utilisateurs')
                <a class="side-link {{ request()->routeIs('users.*') ? 'side-link-active' : '' }}" href="{{ route('users.index') }}" @if (request()->routeIs('users.*')) aria-current="page" @endif>
                    <svg class="icon side-link-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0m2-9a3 3 0 1 0 0-6m1 9a5 5 0 0 1 3 4.5"/></svg>
                    <span>Utilisateurs</span>
                </a>
            @endcan
            <a class="side-link {{ request()->routeIs('notifications.*') ? 'side-link-active' : '' }}" href="{{ route('notifications.index') }}" @if (request()->routeIs('notifications.*')) aria-current="page" @endif>
                <svg class="icon side-link-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12h4"/></svg>
                <span>Notifications</span>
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
                <div class="topbar-actions">
                    @include('components.theme-toggle')
                    <details class="account-menu">
                        <summary class="account-menu-trigger" title="Compte de {{ auth()->user()->name }}">
                            <span class="sr-only">Ouvrir le menu du compte</span>
                            <svg class="icon h-5 w-5" viewBox="0 0 24 24" aria-hidden="true">
                                <circle cx="12" cy="8" r="3.5"/>
                                <path d="M5 20a7 7 0 0 1 14 0"/>
                            </svg>
                        </summary>
                        <div class="account-menu-panel">
                            <div class="account-menu-user">
                                <p class="truncate text-sm font-semibold text-slate-900">{{ auth()->user()->name }}</p>
                                <p class="mt-0.5 truncate text-xs text-slate-500">{{ auth()->user()->email }}</p>
                            </div>
                            <a class="account-menu-link" href="{{ route('account.edit') }}">Mon compte</a>
                            <button type="button" class="account-menu-logout" data-logout-trigger>Déconnexion</button>
                        </div>
                    </details>
                </div>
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
<dialog class="logout-dialog" data-logout-dialog aria-labelledby="logout-dialog-title" aria-describedby="logout-dialog-description">
    <div class="logout-dialog-card">
        <div class="logout-dialog-icon" aria-hidden="true">
            <svg class="icon h-6 w-6" viewBox="0 0 24 24">
                <path d="M10 17l5-5-5-5m5 5H3"/>
                <path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/>
            </svg>
        </div>
        <h2 id="logout-dialog-title" class="mb-2 text-xl font-bold">Se déconnecter ?</h2>
        <p id="logout-dialog-description" class="mb-6 text-sm">Vous devrez vous reconnecter pour accéder à votre compte.</p>
        <div class="logout-dialog-actions">
            <button type="button" class="button-secondary" data-logout-cancel autofocus>Annuler</button>
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="button-danger">Me déconnecter</button>
            </form>
        </div>
    </div>
</dialog>
@else
<main class="min-h-screen">
    @yield('contenu')
</main>
@endauth
</body>
</html>
