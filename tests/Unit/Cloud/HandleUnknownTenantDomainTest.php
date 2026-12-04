<?php

use App\Cloud\HandleUnknownTenantDomain;
use App\Providers\CloudTenancyServiceProvider;
use Illuminate\Http\Request;
use Stancl\Tenancy\Exceptions\TenantCouldNotBeIdentifiedOnDomainException;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

test('unknown cloud host redirects browser traffic to the public site', function () {
    config()->set('cloud.public_url', 'https://fatturino.it');

    $response = (new HandleUnknownTenantDomain)(
        new TenantCouldNotBeIdentifiedOnDomainException('cbfatt01.fatturino.it'),
        Request::create('https://cbfatt01.fatturino.it/', 'GET'),
        fn () => response('ok'),
    );

    expect($response->isRedirect())->toBeTrue()
        ->and($response->headers->get('Location'))->toBe('https://fatturino.it');
});

test('unknown cloud host returns 404 for json clients', function () {
    config()->set('cloud.public_url', 'https://fatturino.it');

    $request = Request::create('https://cbfatt01.fatturino.it/api/v1/ping', 'GET');
    $request->headers->set('Accept', 'application/json');

    expect(fn () => (new HandleUnknownTenantDomain)(
        new TenantCouldNotBeIdentifiedOnDomainException('cbfatt01.fatturino.it'),
        $request,
        fn () => response('ok'),
    ))->toThrow(NotFoundHttpException::class);
});

test('cloud tenancy wires the unknown-host fallback', function () {
    config()->set('cloud.enabled', true);
    config()->set('database.connections.central', config('database.connections.sqlite'));
    config()->set('database.connections.central.database', ':memory:');
    config()->set('tenancy.central_domains', ['cloud.fatturino.test']);
    config()->set('tenancy.database.central_connection', 'central');
    config()->set('tenancy.database.template_tenant_connection', 'sqlite');

    $provider = new CloudTenancyServiceProvider(app());
    $provider->register();
    $provider->boot();

    expect(InitializeTenancyByDomain::$onFail)
        ->toBeInstanceOf(HandleUnknownTenantDomain::class);

    InitializeTenancyByDomain::$onFail = null;
});
