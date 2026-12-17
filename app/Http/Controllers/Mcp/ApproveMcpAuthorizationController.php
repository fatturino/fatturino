<?php

namespace App\Http\Controllers\Mcp;

use App\Enums\ApiAbility;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Server\Registrar as McpRegistrar;
use Laravel\Passport\Bridge\Scope;
use Laravel\Passport\Http\Controllers\ApproveAuthorizationController;
use Psr\Http\Message\ResponseInterface;
use Symfony\Component\HttpFoundation\Response;

class ApproveMcpAuthorizationController extends ApproveAuthorizationController
{
    public function approve(Request $request, ResponseInterface $psrResponse): Response
    {
        $validated = $request->validate([
            'auth_token' => ['required', 'string'],
            'client_id' => ['required'],
            'scopes' => ['required', 'array', 'min:1'],
            'scopes.*' => ['required', 'string', Rule::in(ApiAbility::mcpValues())],
        ]);

        $authRequest = $this->getAuthRequestFromSession($request);

        $selected = array_values(array_unique($validated['scopes']));
        $scopeEntities = array_map(
            static fn (string $id): Scope => new Scope($id),
            [McpRegistrar::OAUTH_SCOPE, ...$selected],
        );

        $authRequest->setScopes($scopeEntities);
        $authRequest->setAuthorizationApproved(true);

        return $this->withErrorHandling(fn () => $this->convertResponse(
            $this->server->completeAuthorizationRequest($authRequest, $psrResponse)
        ), $authRequest->getGrantTypeId() === 'implicit');
    }
}
