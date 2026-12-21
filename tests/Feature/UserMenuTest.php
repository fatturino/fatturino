<?php

use App\Settings\CompanySettings;
use Illuminate\Support\Facades\Blade;

it('renders the company identity, fiscal regime, settings link, and logout action', function () {
    $company = app(CompanySettings::class);
    $company->company_name = 'Studio Bianchi';
    $company->company_fiscal_regime = 'RF19';
    $company->save();

    $html = Blade::render('<x-shell.user-menu />');

    expect($html)
        ->toContain('Studio Bianchi')
        ->toContain('RF19 - Forfettario')
        ->toContain(route('settings.company'))
        ->toContain(__('app.nav.settings'))
        ->toContain('action="'.route('logout').'"')
        ->toContain('>'.__('app.nav.logout').'</span>');
});

it('uses the fiscal regime enum label', function () {
    $company = app(CompanySettings::class);
    $company->company_fiscal_regime = 'RF01';
    $company->save();

    expect(Blade::render('<x-shell.user-menu />'))->toContain('RF01 - Ordinario');
});

it('renders a language submenu trigger and locale options with flags', function () {
    $html = Blade::render('<x-shell.user-menu />');

    expect($html)
        ->toContain(__('app.locale.language'))
        ->toContain('x-ref="localeTrigger"')
        ->toContain('aria-controls="locale-submenu"')
        ->toContain('id="locale-submenu"')
        ->toContain('localeOpen')
        ->toContain('action="'.route('locale.update').'"')
        ->toContain('name="locale" value="it"')
        ->toContain('name="locale" value="en"')
        ->toContain('name="locale" value="de"')
        ->toContain(__('app.locale.it'))
        ->toContain(__('app.locale.en'))
        ->toContain(__('app.locale.de'))
        ->toContain('aria-current="true"')
        ->toContain('#009246') // Italy flag green
        ->toContain('#012169') // UK flag blue
        ->toContain('#FFCE00'); // Germany flag gold
});

it('renders language labels from the active locale', function () {
    app()->setLocale('en');

    $html = Blade::render('<x-shell.user-menu />');

    expect($html)
        ->toContain('Language')
        ->toContain('Settings')
        ->toContain('Log out')
        ->toContain('Open company menu')
        ->not->toContain('app.locale.')
        ->not->toContain('app.nav.');
});

it('renders German chrome labels when the locale is de', function () {
    app()->setLocale('de');

    $html = Blade::render('<x-shell.user-menu />');

    expect($html)
        ->toContain('Sprache')
        ->toContain('Einstellungen')
        ->toContain('Abmelden')
        ->toContain('Deutsch')
        ->not->toContain('app.locale.')
        ->not->toContain('app.nav.');
});

it('renders an accessible disclosure menu with keyboard focus management', function () {
    $html = Blade::render('<x-shell.user-menu />');

    expect($html)
        ->toContain('x-ref="trigger"')
        ->toContain('aria-controls="company-menu"')
        ->toContain(':aria-expanded="open"')
        ->toContain('@keydown.escape.window="onEscape()"')
        ->toContain('x-ref="firstMenuItem"')
        ->toContain('id="company-menu"')
        ->toContain('this.$refs.trigger?.focus()')
        ->toContain('this.$refs.localeTrigger?.focus()')
        ->not->toContain('role="menu"')
        ->not->toContain('role="menuitem"');
});
