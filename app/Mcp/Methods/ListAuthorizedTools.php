<?php

namespace App\Mcp\Methods;

use App\Enums\ApiAbility;
use Laravel\Mcp\Server\Methods\ListTools;
use Laravel\Mcp\Server\Pagination\CursorPaginator;
use Laravel\Mcp\Server\ServerContext;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Transport\JsonRpcRequest;
use Laravel\Mcp\Transport\JsonRpcResponse;

/**
 * tools/list filtered by the current Passport token's domain abilities.
 */
class ListAuthorizedTools extends ListTools
{
    public function handle(JsonRpcRequest $request, ServerContext $context): JsonRpcResponse
    {
        $request->validate([
            'cursor' => ['nullable', 'string'],
            'per_page' => ['nullable', 'integer:strict', 'min:1'],
        ]);

        $map = ApiAbility::mcpToolMap();
        $user = request()->user('api') ?? request()->user();

        $tools = $context->tools()->filter(function (Tool $tool) use ($map, $user): bool {
            $ability = $map[$tool::class] ?? null;
            if ($ability === null) {
                return false;
            }

            if ($user === null || ! method_exists($user, 'tokenCan')) {
                return false;
            }

            return $user->tokenCan($ability->value);
        })->values();

        $paginator = new CursorPaginator(
            items: $tools,
            perPage: $context->perPage($request->get('per_page')),
            cursor: $request->cursor(),
        );

        return JsonRpcResponse::result($request->id, $paginator->paginate('tools'));
    }
}
