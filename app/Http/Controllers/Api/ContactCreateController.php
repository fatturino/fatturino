<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Rules\ItalianTaxCode;
use App\Rules\ItalianVatNumber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContactCreateController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $country = strtoupper(trim((string) ($request->input('country') ?? 'IT')));
        if ($country === '') {
            $country = 'IT';
        }

        $validated = $request->validate([
            'name' => ['required', 'string'],
            'country' => ['nullable', 'string', 'size:2'],
            'email' => ['nullable', 'email'],
            'vat_number' => $country === 'IT' ? ['nullable', new ItalianVatNumber] : ['nullable', 'string'],
            'tax_code' => ['nullable', new ItalianTaxCode],
            'sdi_code' => ['nullable', 'string'],
            'pec' => ['nullable', 'string'],
            'address' => ['nullable', 'string'],
            'postal_code' => ['nullable', 'string'],
            'city' => ['nullable', 'string'],
            'province' => ['nullable', 'string'],
        ]);

        $country = strtoupper((string) ($validated['country'] ?? 'IT'));

        $contact = Contact::create([
            'name' => $validated['name'],
            'country' => $country,
            'country_code' => $country,
            'email' => $validated['email'] ?? null,
            'vat_number' => $validated['vat_number'] ?? null,
            'tax_code' => $validated['tax_code'] ?? null,
            'sdi_code' => $validated['sdi_code'] ?? null,
            'pec' => $validated['pec'] ?? null,
            'address' => $validated['address'] ?? null,
            'postal_code' => $validated['postal_code'] ?? null,
            'city' => $validated['city'] ?? null,
            'province' => $validated['province'] ?? null,
            'is_supplier' => true,
            'is_customer' => false,
        ]);

        return response()->json([
            'id' => $contact->id,
            'name' => $contact->name,
            'vat_number' => $contact->vat_number,
            'tax_code' => $contact->tax_code,
            'email' => $contact->email,
            'country' => $contact->country,
            // Accessors derive flags from invoices; return the stored column.
            'is_supplier' => (bool) $contact->getAttributes()['is_supplier'],
        ], 201);
    }
}
