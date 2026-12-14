<?php

use Illuminate\Support\Facades\Blade;

it('renders every destination in a task-oriented sidebar hierarchy', function () {
    $html = Blade::render('<x-shell.sidebar />');

    expect($html)
        ->toContain('aria-label="Navigazione principale"')
        ->toContain('>Riepilogo</span>')
        ->toContain('>Documenti</p>')
        ->toContain('>Fatture di vendita</span>')
        ->toContain('>Fatture di acquisto</span>')
        ->toContain('>Fisco</p>')
        ->toContain('>Versamenti F24</span>')
        ->toContain('>Corrispettivi</span>')
        ->toContain('>Clienti e fornitori</span>')
        ->toContain('>Dati azienda</span>')
        ->toContain('>Diagnostica</span>')
        ->toContain('>Connessioni MCP</span>')
        ->toContain('>Chiavi API</span>')
        ->toContain('href="'.route('dashboard').'"')
        ->toContain('href="'.route('f24.index').'"')
        ->toContain('href="'.route('receipts.index').'"')
        ->toContain('href="'.route('contacts.index').'"')
        ->toContain('href="'.route('settings.mcp').'"')
        ->toContain('href="'.route('settings.api-keys').'"')
        ->toContain('href="'.route('settings.advanced').'"');

    expect(substr_count($html, '<svg'))->toBe(18);
    expect(strpos($html, '>Documenti</p>'))
        ->toBeLessThan(strpos($html, '>Fisco</p>'))
        ->toBeLessThan(strpos($html, '>Dati</p>'))
        ->toBeLessThan(strpos($html, '>Impostazioni</p>'));
});

it('renders an accessible mobile drawer that traps focus only while open', function () {
    $html = Blade::render('<x-shell.sidebar />');

    expect($html)
        ->toContain('id="app-sidebar"')
        ->toContain('x-trap.inert.noscroll="sidebarOpen && !isDesktop"')
        ->toContain(':inert="!isDesktop && !sidebarOpen"')
        ->toContain(':aria-hidden="(!isDesktop && !sidebarOpen).toString()"')
        ->toContain('x-ref="sidebarClose"')
        ->toContain('aria-label="Chiudi menu"')
        ->toContain('closeSidebar(true)')
        ->toContain('min-h-11');
});

it('renders every sidebar label from the active locale', function () {
    app()->setLocale('en');

    $html = Blade::render('<x-shell.sidebar />');

    expect($html)
        ->toContain('aria-label="Main navigation"')
        ->toContain('aria-label="Close menu"')
        ->toContain('>Overview</span>')
        ->toContain('>Documents</p>')
        ->toContain('>Sales invoices</span>')
        ->toContain('>Purchase invoices</span>')
        ->toContain('>Tax</p>')
        ->toContain('>F24 payments</span>')
        ->toContain('>Receipts register</span>')
        ->toContain('>Customers &amp; suppliers</span>')
        ->toContain('>E-invoicing</span>')
        ->toContain('>MCP connections</span>')
        ->toContain('>API keys</span>')
        ->toContain('>Diagnostics</span>')
        ->toContain('A product by')
        ->toContain('>codebits</a>')
        ->not->toContain('app.nav.');
});

it('pins a Codebits product footer with the current app version outside the scrollable nav', function () {
    $version = trim((string) file_get_contents(base_path('VERSION')));

    $html = Blade::render('<x-shell.sidebar />');

    $productUrl = e('https://codebits.it/?utm_source=fatturino&utm_medium=referral&utm_campaign=footer&ref=fatturino');

    expect($html)
        ->toContain('Un prodotto')
        ->toContain('href="'.$productUrl.'"')
        ->toContain('target="_blank"')
        ->toContain('rel="noopener noreferrer"')
        ->toContain('>codebits</a>')
        ->toContain('>v'.$version.'</span>')
        ->toContain('shrink-0 border-t border-white/10');

    expect(strpos($html, 'flex-1 overflow-y-auto'))
        ->toBeLessThan(strpos($html, 'href="'.$productUrl.'"'));
});
