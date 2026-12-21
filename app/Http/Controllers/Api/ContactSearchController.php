<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContactSearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:1', 'max:100'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = trim((string) $validated['q']);
        $limit = (int) ($validated['limit'] ?? 20);
        $like = '%'.$query.'%';

        $contacts = Contact::query()
            ->where(function ($builder) use ($like): void {
                $builder->where('name', 'like', $like)
                    ->orWhere('vat_number', 'like', $like)
                    ->orWhere('tax_code', 'like', $like)
                    ->orWhere('email', 'like', $like);
            })
            ->orderBy('name')
            ->limit($limit)
            ->get(['id', 'name', 'vat_number', 'tax_code', 'email', 'country']);

        return response()->json([
            'contacts' => $contacts->map(fn (Contact $contact): array => [
                'id' => $contact->id,
                'name' => $contact->name,
                'vat_number' => $contact->vat_number,
                'tax_code' => $contact->tax_code,
                'email' => $contact->email,
                'country' => $contact->country,
            ])->all(),
        ]);
    }
}
