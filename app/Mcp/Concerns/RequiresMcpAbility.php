<?php

namespace App\Mcp\Concerns;

use App\Enums\ApiAbility;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;

trait RequiresMcpAbility
{
    protected function ensureMcpAbility(Request $request, ApiAbility $ability): Response|ResponseFactory|null
    {
        $user = $request->user();

        if ($user === null) {
            return Response::error('Authentication required.');
        }

        if (! method_exists($user, 'tokenCan') || ! $user->tokenCan($ability->value)) {
            return Response::error('Missing required ability: '.$ability->value);
        }

        return null;
    }
}
