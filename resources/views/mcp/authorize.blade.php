<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>{{ __('app.mcp.authorize.html_title') }} - {{ config('app.name', 'Fatturino') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=outfit:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite('resources/css/fatturino.css')
</head>
<body class="bg-canvas font-sans text-content antialiased">
@php
    $redirectUri = request()->query('redirect_uri', $client->redirect_uris[0] ?? null);
    $mcpAbilities = $mcpAbilities ?? \App\Enums\ApiAbility::mcpCases();
    $preselectedAbilities = $preselectedAbilities ?? [];
@endphp
<main class="flex min-h-dvh items-center justify-center bg-app-background px-4 py-8">
    <div class="w-full max-w-lg overflow-hidden rounded-xl border border-border bg-surface shadow-[var(--shadow-elevated)]">
        <div class="border-b border-border px-6 py-5 sm:px-8">
            <img src="{{ asset('brand/logo-dark.svg') }}" alt="Fatturino" class="h-8 w-auto">
            <h1 class="mt-6 text-2xl font-semibold tracking-tight text-content">{{ __('app.mcp.authorize.page_title') }}</h1>
            <p class="mt-2 text-sm leading-6 text-content-muted">
                {{ __('app.mcp.authorize.lead') }}
            </p>
        </div>

        <div class="space-y-4 px-6 py-5 sm:px-8">
            <div class="rounded-lg border border-border bg-surface-muted p-4">
                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-content-muted">{{ __('app.mcp.authorize.requester_label') }}</p>
                <p class="mt-2 text-base font-semibold text-content">{{ $client->name }}</p>
                @if ($client->client_uri ?? null)
                    <x-app-link
                        :href="$client->client_uri"
                        external
                        target="_blank"
                        rel="noopener noreferrer"
                        class="mt-1 block text-sm text-primary underline break-all"
                    >
                        {{ $client->client_uri }}
                    </x-app-link>
                @endif
                @if ($redirectUri)
                    <p class="mt-3 text-xs leading-5 text-content-muted break-all">
                        {{ __('app.mcp.authorize.redirect_after') }} <span class="font-medium text-content">{{ $redirectUri }}</span>
                    </p>
                @endif
            </div>

            <div class="rounded-lg border border-border p-4">
                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-content-muted">{{ __('app.mcp.authorize.connected_as_label') }}</p>
                <p class="mt-2 font-medium text-content">{{ $user->email }}</p>
            </div>

            <div class="rounded-lg border border-border p-4">
                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-content-muted">{{ __('app.mcp.authorize.tools_label') }}</p>
                <p class="mt-2 text-sm text-content-muted">{{ __('app.mcp.authorize.tools_hint') }}</p>

                @if ($errors->any())
                    <p class="mt-3 text-sm text-danger" role="alert">{{ $errors->first() }}</p>
                @endif

                <div class="mt-4 space-y-3" id="abilityList">
                    <label class="flex cursor-pointer items-start justify-between gap-3 border-b border-border pb-3">
                        <span>
                            <span class="block text-sm font-medium text-content">{{ __('app.mcp.authorize.select_all_title') }}</span>
                            <span class="mt-0.5 block text-xs text-content-muted">{{ __('app.mcp.authorize.select_all_hint') }}</span>
                        </span>
                        <input
                            type="checkbox"
                            id="abilitySelectAll"
                            class="mt-1 size-4 rounded border-border text-primary focus:ring-primary/20"
                        >
                    </label>

                    @foreach ($mcpAbilities as $ability)
                        <label class="flex cursor-pointer items-start justify-between gap-3">
                            <span>
                                <span class="block text-sm font-medium text-content">{{ $ability->label() }}</span>
                                <span class="mt-0.5 block font-mono text-xs text-content-muted">{{ $ability->value }}</span>
                            </span>
                            <input
                                type="checkbox"
                                name="scopes[]"
                                value="{{ $ability->value }}"
                                form="authorizeForm"
                                class="ability-checkbox mt-1 size-4 rounded border-border text-primary focus:ring-primary/20"
                                @checked(in_array($ability->value, $preselectedAbilities, true) || old('scopes') && in_array($ability->value, (array) old('scopes'), true))
                            >
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="flex flex-col-reverse gap-3 border-t border-border px-6 py-5 sm:flex-row sm:px-8">
            <form method="POST" action="{{ route('passport.authorizations.deny') }}" class="sm:flex-1">
                @csrf
                @method('DELETE')
                <input type="hidden" name="client_id" value="{{ $client->id }}">
                <input type="hidden" name="auth_token" value="{{ $authToken }}">
                <button type="submit" class="inline-flex h-12 w-full items-center justify-center rounded-lg border border-border bg-white px-5 text-sm font-semibold text-content transition hover:bg-surface-muted focus:outline-none focus:ring-3 focus:ring-primary/15">
                    {{ __('app.mcp.authorize.reject') }}
                </button>
            </form>

            <form method="POST" action="{{ route('passport.authorizations.approve') }}" class="sm:flex-1" id="authorizeForm">
                @csrf
                <input type="hidden" name="client_id" value="{{ $client->id }}">
                <input type="hidden" name="auth_token" value="{{ $authToken }}">
                <button type="submit" id="authorizeButton" class="inline-flex h-12 w-full items-center justify-center rounded-lg bg-primary px-5 text-sm font-semibold text-white transition hover:bg-primary-hover focus:outline-none focus:ring-3 focus:ring-primary/20 disabled:cursor-not-allowed disabled:opacity-60">
                    <span id="authorizeText">{{ __('app.mcp.authorize.approve') }}</span>
                </button>
            </form>
        </div>
    </div>
</main>
<script>
    (function () {
        const form = document.getElementById('authorizeForm');
        const selectAll = document.getElementById('abilitySelectAll');
        const boxes = () => Array.from(document.querySelectorAll('.ability-checkbox'));
        const i18n = @json([
            'alert_select_one' => __('app.mcp.authorize.alert_select_one'),
            'authorizing' => __('app.mcp.authorize.authorizing'),
        ]);

        function syncSelectAll() {
            const all = boxes();
            if (!selectAll || all.length === 0) {
                return;
            }
            selectAll.checked = all.every((box) => box.checked);
            selectAll.indeterminate = !selectAll.checked && all.some((box) => box.checked);
        }

        selectAll?.addEventListener('change', function () {
            boxes().forEach((box) => {
                box.checked = selectAll.checked;
            });
        });

        boxes().forEach((box) => box.addEventListener('change', syncSelectAll));
        syncSelectAll();

        form?.addEventListener('submit', function (event) {
            if (!boxes().some((box) => box.checked)) {
                event.preventDefault();
                alert(i18n.alert_select_one);
                return;
            }
            const button = document.getElementById('authorizeButton');
            const label = document.getElementById('authorizeText');
            if (button) {
                button.disabled = true;
            }
            if (label) {
                label.textContent = i18n.authorizing;
            }
        });
    })();
</script>
</body>
</html>