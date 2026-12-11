@props(['inputId'])

<button
    type="button"
    class="password-toggle hidden"
    data-password-toggle
    aria-controls="{{ $inputId }}"
    aria-label="Afficher le mot de passe"
    aria-pressed="false"
    title="Afficher le mot de passe"
>
    <svg class="icon" data-password-icon="visible" viewBox="0 0 24 24" aria-hidden="true">
        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
        <circle cx="12" cy="12" r="3"/>
    </svg>
    <svg class="icon hidden" data-password-icon="hidden" viewBox="0 0 24 24" aria-hidden="true">
        <path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
        <path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a14.8 14.8 0 0 1-3.2 4.1M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1.4 0 2.7-.4 3.8-1"/>
    </svg>
    <span class="sr-only" data-password-toggle-label>Afficher le mot de passe</span>
</button>
