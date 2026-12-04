@php
    $billingUrl = (string) config('cloud.billing_url', 'https://fatturino.it/billing');
    $portalLoginUrl = preg_replace('#/billing/?$#', '/login', $billingUrl) ?: 'https://fatturino.it/login';
@endphp
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>Riprendi Fatturino Cloud · Fatturino</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=outfit:400,500,600,700&display=swap" rel="stylesheet">
    @vite('resources/css/fatturino.css')
</head>
<body class="bg-canvas font-sans text-content antialiased">
    <main class="flex min-h-dvh items-center justify-center px-4 py-10 sm:px-6">
        <article class="w-full max-w-lg rounded-xl border border-border bg-surface p-6 sm:p-8">
            <img src="{{ asset('brand/logo-dark.svg') }}" alt="Fatturino" class="h-8 w-auto">

            <div class="mt-8">
                <h1 class="text-2xl font-semibold tracking-tight text-content sm:text-[1.75rem]">
                    Riprendi Fatturino Cloud
                </h1>
                <p class="mt-3 text-sm leading-6 text-content-muted">
                    Il periodo gratuito o l’abbonamento è terminato. Il tuo spazio di lavoro resta fermo finché non riattivi Cloud: i dati dell’istanza non spariscono.
                </p>
            </div>

            <div class="mt-6 rounded-lg border border-warning/25 bg-warning-bg px-4 py-3 text-sm leading-5 text-warning" role="status">
                <p class="font-semibold">Accesso sospeso</p>
                <p class="mt-1">Per tornare a fatturare e gestire i documenti, completa il rinnovo dal pannello Cloud.</p>
            </div>

            <ul class="mt-6 space-y-3 text-sm leading-6 text-content">
                <li class="flex gap-3">
                    <span class="mt-2 size-1.5 shrink-0 rounded-full bg-primary" aria-hidden="true"></span>
                    <span>Fatture, XML e flussi SDI di nuovo nello stesso posto di lavoro.</span>
                </li>
                <li class="flex gap-3">
                    <span class="mt-2 size-1.5 shrink-0 rounded-full bg-primary" aria-hidden="true"></span>
                    <span>Clienti, documenti e impostazioni dell’istanza restano dove li hai lasciati.</span>
                </li>
                <li class="flex gap-3">
                    <span class="mt-2 size-1.5 shrink-0 rounded-full bg-primary" aria-hidden="true"></span>
                    <span>Pagamento e rinnovo si gestiscono dal pannello Cloud in pochi passaggi.</span>
                </li>
            </ul>

            <div class="mt-8 space-y-3">
                <x-app-link
                    :href="$billingUrl"
                    external
                    class="inline-flex h-11 w-full items-center justify-center rounded-lg bg-primary px-5 text-sm font-semibold text-white transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus:ring-2 focus:ring-primary/20"
                >
                    Gestisci abbonamento
                </x-app-link>
                <p class="text-center text-sm text-content-muted">
                    <x-app-link :href="$portalLoginUrl" external class="font-medium text-primary hover:text-primary-hover focus:outline-none focus:underline">
                        Accedi al pannello Cloud
                    </x-app-link>
                </p>
            </div>
        </article>
    </main>
</body>
</html>
