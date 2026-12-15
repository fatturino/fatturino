<?php

namespace App\Mcp\Tools;

use App\Enums\ApiAbility;
use App\Mcp\Concerns\RequiresMcpAbility;
use App\Models\Contact;
use App\Rules\ItalianTaxCode;
use App\Rules\ItalianVatNumber;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[Description('Create a supplier contact for use with self-invoices. Required: name and country (ISO 2-letter, default IT). Sets is_supplier=true. Optional address and tax fields match the UI contact form.')]
#[IsIdempotent(false)]
class CreateContactTool extends Tool
{
    use RequiresMcpAbility;

    public function handle(Request $request): Response|ResponseFactory
    {
        if ($denied = $this->ensureMcpAbility($request, ApiAbility::ContactsWrite)) {
            return $denied;
        }

        try {
            $country = strtoupper(trim((string) ($request->get('country') ?? 'IT')));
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
        } catch (ValidationException $exception) {
            return Response::error(collect($exception->errors())->flatten()->implode(' '));
        }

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

        return Response::structured([
            'id' => $contact->id,
            'name' => $contact->name,
            'vat_number' => $contact->vat_number,
            'tax_code' => $contact->tax_code,
            'email' => $contact->email,
            'country' => $contact->country,
            // Accessors derive flags from invoices; return the stored column.
            'is_supplier' => (bool) $contact->getAttributes()['is_supplier'],
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()
                ->description('Contact / company name.')
                ->required(),
            'country' => $schema->string()
                ->description('ISO 3166-1 alpha-2 country code (default IT).'),
            'email' => $schema->string()
                ->description('Optional email address.'),
            'vat_number' => $schema->string()
                ->description('Optional VAT number (validated for IT).'),
            'tax_code' => $schema->string()
                ->description('Optional tax code / codice fiscale.'),
            'sdi_code' => $schema->string()
                ->description('Optional SDI recipient code.'),
            'pec' => $schema->string()
                ->description('Optional PEC address.'),
            'address' => $schema->string()
                ->description('Optional street address.'),
            'postal_code' => $schema->string()
                ->description('Optional postal code.'),
            'city' => $schema->string()
                ->description('Optional city.'),
            'province' => $schema->string()
                ->description('Optional province code.'),
        ];
    }
}
