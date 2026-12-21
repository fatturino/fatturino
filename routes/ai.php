<?php

use App\Mcp\Servers\FatturinoServer;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;
use Laravel\Mcp\Server\Registrar as McpRegistrar;
use Laravel\Passport\Http\Middleware\CheckToken;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;

$tenantMiddleware = config('cloud.enabled')
    ? [InitializeTenancyByDomain::class]
    : [];

Route::middleware($tenantMiddleware)->group(function (): void {
    Mcp::oauthRoutes();

    Mcp::web('/mcp', FatturinoServer::class)
        ->middleware([
            'auth:api',
            CheckToken::using(McpRegistrar::OAUTH_SCOPE),
            'throttle:mcp',
        ]);
});
