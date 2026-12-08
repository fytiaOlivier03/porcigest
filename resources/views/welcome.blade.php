@extends('layouts.app')
@section('titre', 'Gestion d’élevage porcin')
@section('contenu')
<div class="landing-shell">
    <header class="landing-nav">
        <a class="flex items-center gap-3 text-xl font-bold tracking-tight text-brand-900" href="{{ url('/') }}">
            <span class="brand-mark bg-brand-900">
                <svg class="brand-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5.5 9 4 5l5 2.1A9 9 0 0 1 12 6.5c1.1 0 2.1.2 3 .6L20 5l-1.5 5a7.5 7.5 0 0 1 1 3.8 6 6 0 0 1-6 6H10a6 6 0 0 1-6-6A7.5 7.5 0 0 1 5.5 9Z"/><ellipse cx="12" cy="14" rx="3" ry="2"/><path d="M10.8 14v.1m2.4-.1v.1"/></svg>
            </span>
            PorciGest
        </a>
        <div class="flex items-center gap-3">
            @include('components.theme-toggle')
            <a class="button-link-secondary" href="{{ route('login') }}">Se connecter</a>
        </div>
    </header>

    <main>
        <section class="landing-hero" aria-labelledby="landing-title">
            <div class="relative z-10">
                <span class="inline-flex items-center gap-2 rounded-full border border-brand-100 bg-white px-3 py-1.5 text-xs font-bold uppercase tracking-[.12em] text-brand-700 shadow-sm">
                    <span class="h-2 w-2 rounded-full bg-brand-500" aria-hidden="true"></span>
                    Gestion d’élevage
                </span>
                <h1 id="landing-title" class="mt-6 max-w-2xl text-4xl font-bold leading-tight tracking-tight text-slate-950 sm:text-5xl lg:text-6xl">
                    Une gestion plus claire, au rythme de votre élevage.
                </h1>
                <p class="mt-5 max-w-xl text-base leading-7 text-slate-600 sm:text-lg">
                    Suivez vos campagnes, maîtrisez vos stocks et gardez une vue fiable sur les performances de votre exploitation.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a class="button-link" href="{{ route('login') }}">Accéder à mon espace <span class="ml-2" aria-hidden="true">→</span></a>
                    <a class="button-link-secondary" href="#fonctionnalites">Découvrir les outils</a>
                </div>
                <p class="mt-5 text-sm text-slate-500">Un espace de travail organisé pour le suivi quotidien de votre activité.</p>
            </div>

            <div class="relative z-10">
                <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white p-3 shadow-2xl shadow-brand-900/10 sm:p-5">
                    <div class="flex items-center justify-between border-b border-slate-100 px-2 pb-4">
                        <div>
                            <p class="mb-0 text-xs font-semibold uppercase tracking-[.14em] text-brand-700">PorciGest</p>
                            <h2 class="mb-0 mt-1 text-lg font-bold text-slate-900">Suivi de l’exploitation</h2>
                        </div>
                        <span class="rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700">Vue d’ensemble</span>
                    </div>
                    <div class="grid gap-3 py-4 sm:grid-cols-2">
                        <div class="rounded-2xl bg-brand-50 p-4">
                            <p class="mb-1 text-sm font-medium text-slate-500">Campagnes</p>
                            <p class="mb-0 text-lg font-bold text-brand-900">Suivi des lots</p>
                        </div>
                        <div class="rounded-2xl bg-amber-50 p-4">
                            <p class="mb-1 text-sm font-medium text-slate-500">Stocks</p>
                            <p class="mb-0 text-lg font-bold text-amber-900">Seuils maîtrisés</p>
                        </div>
                        <div class="rounded-2xl border border-slate-100 p-4 sm:col-span-2">
                            <div class="mb-4 flex items-center justify-between gap-3">
                                <div>
                                    <p class="mb-1 text-sm font-semibold text-slate-900">Activité quotidienne</p>
                                    <p class="mb-0 text-xs text-slate-500">Des informations réunies au même endroit</p>
                                </div>
                                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-50 text-brand-700" aria-hidden="true">
                                    <svg class="icon h-5 w-5" viewBox="0 0 24 24"><path d="M4 19V5m0 14h16M8 15l3-4 3 2 5-7"/></svg>
                                </span>
                            </div>
                            <div class="flex items-end gap-2" aria-hidden="true">
                                <span class="h-8 flex-1 rounded-t-md bg-brand-100"></span>
                                <span class="h-12 flex-1 rounded-t-md bg-brand-100"></span>
                                <span class="h-10 flex-1 rounded-t-md bg-brand-500/70"></span>
                                <span class="h-16 flex-1 rounded-t-md bg-brand-500"></span>
                                <span class="h-14 flex-1 rounded-t-md bg-brand-100"></span>
                                <span class="h-20 flex-1 rounded-t-md bg-brand-700"></span>
                                <span class="h-12 flex-1 rounded-t-md bg-brand-100"></span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="absolute -bottom-5 -left-4 -z-0 hidden h-24 w-24 rounded-full bg-amber-200/60 blur-2xl sm:block"></div>
            </div>
        </section>

        <section id="fonctionnalites" class="mx-auto max-w-7xl px-5 pb-16 pt-3 sm:px-8 sm:pb-24">
            <div class="mb-8 max-w-2xl">
                <p class="page-eyebrow">Des outils pensés pour le terrain</p>
                <h2 class="mb-2 text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">Les essentiels de votre exploitation, bien organisés.</h2>
                <p class="mb-0">Retrouvez les informations utiles et les opérations courantes dans un espace unique.</p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <article class="landing-feature">
                    <span class="landing-icon" aria-hidden="true">
                        <svg class="icon h-5 w-5" viewBox="0 0 24 24"><path d="M4 19V5m0 14h16M8 15l3-4 3 2 5-7"/></svg>
                    </span>
                    <h3 class="mb-2 text-base font-bold">Campagnes</h3>
                    <p class="mb-0 text-sm">Suivez les lots, les effectifs et les étapes de production.</p>
                </article>
                <article class="landing-feature">
                    <span class="landing-icon" aria-hidden="true">
                        <svg class="icon h-5 w-5" viewBox="0 0 24 24"><path d="M5 8h14l1 12H4L5 8Zm3 0V6a4 4 0 0 1 8 0v2"/></svg>
                    </span>
                    <h3 class="mb-2 text-base font-bold">Stocks</h3>
                    <p class="mb-0 text-sm">Consultez les quantités disponibles et tracez les mouvements.</p>
                </article>
                <article class="landing-feature">
                    <span class="landing-icon" aria-hidden="true">
                        <svg class="icon h-5 w-5" viewBox="0 0 24 24"><path d="M12 3v18m5-13a4 4 0 0 0-4-3h-2a4 4 0 0 0 0 8h2a4 4 0 0 1 0 8h-2a4 4 0 0 1-4-3"/></svg>
                    </span>
                    <h3 class="mb-2 text-base font-bold">Finances</h3>
                    <p class="mb-0 text-sm">Visualisez les recettes, les dépenses et la marge simplifiée.</p>
                </article>
                <article class="landing-feature">
                    <span class="landing-icon" aria-hidden="true">
                        <svg class="icon h-5 w-5" viewBox="0 0 24 24"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m9 12 2 2 4-4"/></svg>
                    </span>
                    <h3 class="mb-2 text-base font-bold">Suivi technique</h3>
                    <p class="mb-0 text-sm">Centralisez les activités et les indicateurs zootechniques.</p>
                </article>
            </div>
        </section>
    </main>

    <footer class="border-t border-slate-200 bg-white px-5 py-5 text-center text-sm text-slate-500 sm:px-8">
        PorciGest <span aria-hidden="true">·</span> Gestion claire, élevage maîtrisé.
    </footer>
</div>
@endsection
