<?php

namespace App\Http\Controllers\Api;

use App\Enums\AtecoCode;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AtecoSearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));

        if (mb_strlen($query) < 2) {
            return response()->json([]);
        }

        $results = AtecoCode::options($query);
        $payload = array_map(
            function (array $result): array {
                $entry = AtecoCode::find($result['id']);
                $coefficienti = AtecoCode::coefficienti($result['id']);

                return [
                    'code' => $result['id'],
                    'description' => $entry['titolo'] ?? $result['name'],
                    'coefficienti' => $coefficienti,
                    'coefficiente' => count($coefficienti) === 1 ? $coefficienti[0] : null,
                ];
            },
            array_slice($results, 0, 50)
        );

        return response()->json($payload);
    }
}
