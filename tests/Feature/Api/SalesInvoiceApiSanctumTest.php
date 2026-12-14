<?php

use App\Models\Contact;
use App\Models\Sequence;
use App\Models\User;

it('rejects sales invoice api create without sanctum authentication', function () {
    $contact = Contact::factory()->create();
    $sequence = Sequence::factory()->create();

    $response = $this->postJson('/api/v1/sales-invoices', salesInvoiceApiPayload($contact->id, $sequence->id));

    $response->assertUnauthorized();
});

it('supports sales invoice api create with sanctum session authentication', function () {
    $user = User::factory()->create();
    $contact = Contact::factory()->create();
    $sequence = Sequence::factory()->create();

    $response = $this
        ->actingAs($user)
        ->postJson('/api/v1/sales-invoices', salesInvoiceApiPayload($contact->id, $sequence->id));

    $response->assertOk();
    $response->assertJsonPath('message', 'Fattura creata.');
    expect($response->json('invoice_id'))->not->toBeNull();
});
