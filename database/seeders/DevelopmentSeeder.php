<?php

namespace Database\Seeders;

use App\Enums\VatRate;
use App\Models\Contact;
use App\Models\EiInboundLog;
use App\Models\EiOutboundLog;
use App\Models\FiscalDocument;
use App\Models\FiscalDocumentLine;
use App\Models\Payment;
use App\Models\SdiOutboundSubmission;
use App\Models\Sequence;
use App\Models\User;
use App\Settings\CompanySettings;
use App\Settings\InvoiceSettings;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Local development dataset (full app capabilities, not demo mode).
 *
 * WARNING: development only. Re-running wipes operational data (contacts,
 * documents, payments, SDI logs) and recreates a fixed sample set.
 */
class DevelopmentSeeder extends Seeder
{
    /** @var array<string, FiscalDocument> */
    private array $documents = [];

    public function run(): void
    {
        DB::transaction(function (): void {
            $this->seedUser();
            $this->seedCompanyAndInvoiceSettings();
            $this->resetOperationalData();
            $this->seedContacts();
            $this->seedSalesInvoices();
            $this->seedPurchaseInvoices();
            $this->seedSelfInvoices();
            $this->seedProformas();
            $this->seedCreditNotes();
            $this->seedPayments();
            $this->seedSdiArtifacts();
        });
    }

    private function seedUser(): void
    {
        User::updateOrCreate(
            ['email' => 'utente@fatturino.it'],
            [
                'name' => 'Utente Fatturino',
                'password' => Hash::make('password'),
                'is_admin' => true,
            ]
        );
    }

    private function seedCompanyAndInvoiceSettings(): void
    {
        $company = app(CompanySettings::class);
        $company->company_name = 'Studio Dev Fatturino S.r.l.';
        $company->company_vat_number = 'IT12345678903';
        $company->company_tax_code = '12345678903';
        $company->company_address = 'Via Roma 42';
        $company->company_city = 'Milano';
        $company->company_postal_code = '20121';
        $company->company_province = 'MI';
        $company->company_country = 'IT';
        $company->company_email = 'amministrazione@dev-fatturino.it';
        $company->company_pec = 'dev-fatturino@pec.it';
        $company->company_sdi_code = 'M5UXCR1';
        $company->company_fiscal_regime = 'RF01';
        $company->save();

        $invoice = app(InvoiceSettings::class);
        $invoice->default_sequence_sales = $this->resolveSequence('Fatture Elettroniche', 'sales', '{SEQ}')->id;
        $invoice->default_sequence_purchase = $this->resolveSequence('Acquisti', 'purchase', 'ACQ-{SEQ}')->id;
        $invoice->default_sequence_proforma = $this->resolveSequence('ProForma', 'proforma', 'PRO-{SEQ}')->id;
        $invoice->default_sequence_self_invoice = $this->resolveSequence('Autofatture', 'self_invoice', 'AUTO-{SEQ}')->id;
        $invoice->default_sequence_credit_notes = $this->resolveSequence('Note di Credito', 'credit_note', 'NC-{SEQ}')->id;
        $invoice->default_vat_rate = VatRate::R22;
        $invoice->default_payment_method = 'MP05';
        $invoice->default_payment_terms = 'TP02';
        $invoice->default_bank_name = 'Intesa Sanpaolo';
        $invoice->default_bank_iban = 'IT60X0542811101000000123456';
        $invoice->default_notes = 'Pagamento entro 30 giorni dalla data fattura.';
        $invoice->withholding_tax_enabled = true;
        $invoice->withholding_tax_percent = '20.00';
        $invoice->yearly_numbering_reset = true;
        $invoice->save();
    }

    private function resetOperationalData(): void
    {
        DB::table('in_app_notifications')->delete();
        DB::table('document_events')->delete();
        DB::table('sdi_outbound_submissions')->delete();
        DB::table('sdi_uuid_links')->delete();
        DB::table('payments')->delete();
        DB::table('ei_outbound_logs')->delete();
        DB::table('ei_inbound_logs')->delete();
        DB::table('fiscal_documents_lines')->delete();
        DB::table('fiscal_documents')->delete();
        DB::table('contacts')->delete();
    }

    private function seedContacts(): void
    {
        $now = now();

        Contact::insert([
            $this->contact('Mario Rossi S.r.l.', 'IT12345678903', '12345678903', 'info@mariorossi.it', 'Via Roma 10', 'Milano', '20100', 'MI', true, false, $now, 'M5UXCR1', 'IT', 'mario.rossi@pec.it'),
            $this->contact('Bianchi & Verdi S.n.c.', 'IT55544433324', '55544433324', 'info@bianchiverdi.it', 'Corso Vittorio Emanuele 45', 'Roma', '00100', 'RM', true, false, $now, '0000000', 'IT', 'bianchi.verdi@legalmail.it'),
            $this->contact('Luca Ferrari', 'IT77788899901', 'FRRLCU80A01F205N', 'luca.ferrari@example.com', 'Via Garibaldi 3', 'Firenze', '50100', 'FI', true, false, $now, 'T04ZHR3'),
            $this->contact('Deutsches Unternehmen GmbH', 'DE123456789', null, 'kontakt@deutsches-unternehmen.de', 'Hauptstraße 100', 'Berlin', '10115', null, true, true, $now, null, 'DE'),
            $this->contact('American Company Inc.', 'US-EIN-123456789', null, 'billing@americancompany.com', '123 Main Street', 'New York', '10001', null, true, false, $now, null, 'US'),
            $this->contact('Forniture Elettriche S.p.A.', 'IT09876543217', '09876543217', 'amministrazione@forniture.it', 'Via delle Industrie 5', 'Torino', '10100', 'TO', false, true, $now, '0000000', 'IT', 'forniture@pec.it'),
            $this->contact('Studio Legale Esposito', 'IT33322211104', 'SPSGPP75M12F839B', 'info@studioesposito.it', 'Piazza San Marco 7', 'Napoli', '80100', 'NA', false, true, $now, 'KRRH6B9', 'IT', 'studio.esposito@pec.it'),
            $this->contact('Cloud Services Ireland Ltd', 'IE6388047V', null, 'billing@cloudservices.example', 'Grand Canal Dock 4', 'Dublin', 'D02', null, false, true, $now, null, 'IE'),
        ]);
    }

    private function seedSalesInvoices(): void
    {
        $today = now()->startOfDay();
        $sequence = $this->resolveSequence('Fatture Elettroniche', 'sales', '{SEQ}');
        $seq = 0;

        // 1: simple paid invoice with bank details
        $this->createDocument('sales-simple', [
            'type' => 'sales',
            'number' => (string) (++$seq),
            'sequential_number' => $seq,
            'sequence_id' => $sequence->id,
            'date' => $today->copy()->subMonths(2),
            'contact' => 'Mario Rossi S.r.l.',
            'status' => 'sent',
            'due_date' => $today->copy()->subMonths(2)->addDays(30),
            'bank_name' => 'Intesa Sanpaolo',
            'bank_iban' => 'IT60X0542811101000000123456',
            'notes' => 'Pagamento entro 30 giorni dalla data fattura.',
            'lines' => [
                ['description' => 'Consulenza informatica', 'quantity' => 2, 'unit' => 'ora', 'unit_price' => 50000, 'vat_rate' => VatRate::R22],
            ],
        ]);

        // 2: multi-line mixed VAT (22% + 10%)
        $this->createDocument('sales-mixed-vat', [
            'type' => 'sales',
            'number' => (string) (++$seq),
            'sequential_number' => $seq,
            'sequence_id' => $sequence->id,
            'date' => $today->copy()->subMonths(1)->subDays(10),
            'contact' => 'Bianchi & Verdi S.n.c.',
            'status' => 'sent',
            'due_date' => $today->copy()->subMonths(1)->addDays(20),
            'lines' => [
                ['description' => 'Consulenza informatica', 'quantity' => 3, 'unit' => 'ora', 'unit_price' => 50000, 'vat_rate' => VatRate::R22],
                ['description' => 'Hosting web annuale', 'quantity' => 1, 'unit' => 'anno', 'unit_price' => 12000, 'vat_rate' => VatRate::R22],
                ['description' => 'Assistenza tecnica', 'quantity' => 2, 'unit' => 'ora', 'unit_price' => 8000, 'vat_rate' => VatRate::R10],
            ],
        ]);

        // 3: withholding tax 20%
        $this->createDocument('sales-withholding', [
            'type' => 'sales',
            'number' => (string) (++$seq),
            'sequential_number' => $seq,
            'sequence_id' => $sequence->id,
            'date' => $today->copy()->subDays(40),
            'contact' => 'Luca Ferrari',
            'status' => 'sent',
            'due_date' => $today->copy()->subDays(10),
            'withholding_tax_enabled' => true,
            'withholding_tax_percent' => '20.00',
            'notes' => 'Ritenuta d\'acconto 20% a carico del committente ex art. 25 DPR 600/73.',
            'lines' => [
                ['description' => 'Consulenza informatica', 'quantity' => 4, 'unit' => 'ora', 'unit_price' => 50000, 'vat_rate' => VatRate::R22],
            ],
        ]);

        // 4: stamp duty on exempt invoice
        $this->createDocument('sales-stamp-duty', [
            'type' => 'sales',
            'number' => (string) (++$seq),
            'sequential_number' => $seq,
            'sequence_id' => $sequence->id,
            'date' => $today->copy()->subDays(35),
            'contact' => 'Mario Rossi S.r.l.',
            'status' => 'sent',
            'due_date' => $today->copy()->subDays(5),
            'stamp_duty_applied' => true,
            'stamp_duty_amount' => 200,
            'stamp_duty_charged_to_customer' => true,
            'notes' => 'Imposta di bollo assolta in modo virtuale ai sensi del DM 17/06/2014.',
            'lines' => [
                ['description' => 'Consulenza finanziaria', 'quantity' => 2, 'unit' => 'ora', 'unit_price' => 30000, 'vat_rate' => VatRate::N4],
            ],
        ]);

        // 5: fund contribution (rivalsa INPS 4%)
        $this->createDocument('sales-fund', [
            'type' => 'sales',
            'number' => (string) (++$seq),
            'sequential_number' => $seq,
            'sequence_id' => $sequence->id,
            'date' => $today->copy()->subDays(28),
            'contact' => 'Bianchi & Verdi S.n.c.',
            'status' => 'sent',
            'due_date' => $today->copy()->addDays(2),
            'fund_enabled' => true,
            'fund_type' => 'INPS',
            'fund_percent' => '4.00',
            'fund_vat_rate' => VatRate::R22->value,
            'fund_has_deduction' => false,
            'lines' => [
                ['description' => 'Consulenza informatica', 'quantity' => 5, 'unit' => 'ora', 'unit_price' => 50000, 'vat_rate' => VatRate::R22],
            ],
        ]);

        // 6: EU intra-community (N3.2)
        $this->createDocument('sales-eu', [
            'type' => 'sales',
            'number' => (string) (++$seq),
            'sequential_number' => $seq,
            'sequence_id' => $sequence->id,
            'date' => $today->copy()->subDays(22),
            'contact' => 'Deutsches Unternehmen GmbH',
            'status' => 'sent',
            'due_date' => $today->copy()->addDays(8),
            'lines' => [
                ['description' => 'Licenza software (UE)', 'quantity' => 2, 'unit' => 'licenza', 'unit_price' => 100000, 'vat_rate' => VatRate::N3_2],
            ],
        ]);

        // 7: non-EU export (N2.1)
        $this->createDocument('sales-export', [
            'type' => 'sales',
            'number' => (string) (++$seq),
            'sequential_number' => $seq,
            'sequence_id' => $sequence->id,
            'date' => $today->copy()->subDays(18),
            'contact' => 'American Company Inc.',
            'status' => 'sent',
            'due_date' => $today->copy()->addDays(12),
            'lines' => [
                ['description' => 'Servizio digitale (Extra-UE)', 'quantity' => 1, 'unit' => 'progetto', 'unit_price' => 75000, 'vat_rate' => VatRate::N2_1],
            ],
        ]);

        // 8: SDI delivered
        $this->createDocument('sales-sdi-delivered', [
            'type' => 'sales',
            'number' => (string) (++$seq),
            'sequential_number' => $seq,
            'sequence_id' => $sequence->id,
            'date' => $today->copy()->subDays(25),
            'contact' => 'Mario Rossi S.r.l.',
            'status' => 'sent',
            'due_date' => $today->copy()->addDays(5),
            'sdi_status' => 'delivered',
            'sdi_uuid' => (string) Str::uuid(),
            'sdi_sent_at' => $today->copy()->subDays(24),
            'lines' => [
                ['description' => 'Formazione aziendale', 'quantity' => 2, 'unit' => 'giorno', 'unit_price' => 25000, 'vat_rate' => VatRate::R22],
            ],
        ]);

        // 9: SDI sent (pending outcome)
        $this->createDocument('sales-sdi-sent', [
            'type' => 'sales',
            'number' => (string) (++$seq),
            'sequential_number' => $seq,
            'sequence_id' => $sequence->id,
            'date' => $today->copy()->subDays(8),
            'contact' => 'Bianchi & Verdi S.n.c.',
            'status' => 'sent',
            'due_date' => $today->copy()->addDays(22),
            'sdi_status' => 'sent',
            'sdi_uuid' => (string) Str::uuid(),
            'sdi_sent_at' => $today->copy()->subDays(7),
            'lines' => [
                ['description' => 'Hosting web annuale', 'quantity' => 2, 'unit' => 'anno', 'unit_price' => 12000, 'vat_rate' => VatRate::R22],
                ['description' => 'Assistenza tecnica', 'quantity' => 3, 'unit' => 'ora', 'unit_price' => 8000, 'vat_rate' => VatRate::R10],
            ],
        ]);

        // 10: SDI rejected (editable again)
        $this->createDocument('sales-sdi-rejected', [
            'type' => 'sales',
            'number' => (string) (++$seq),
            'sequential_number' => $seq,
            'sequence_id' => $sequence->id,
            'date' => $today->copy()->subDays(6),
            'contact' => 'Luca Ferrari',
            'status' => 'sent',
            'due_date' => $today->copy()->addDays(24),
            'sdi_status' => 'rejected',
            'sdi_uuid' => (string) Str::uuid(),
            'sdi_sent_at' => $today->copy()->subDays(5),
            'sdi_message' => 'Errore 00400: il valore del campo TipoDocumento non è corretto.',
            'withholding_tax_enabled' => true,
            'withholding_tax_percent' => '20.00',
            'lines' => [
                ['description' => 'Consulenza informatica', 'quantity' => 6, 'unit' => 'ora', 'unit_price' => 50000, 'vat_rate' => VatRate::R22],
            ],
        ]);

        // 11: ready for SDI
        $this->createDocument('sales-xml-validated', [
            'type' => 'sales',
            'number' => (string) (++$seq),
            'sequential_number' => $seq,
            'sequence_id' => $sequence->id,
            'date' => $today->copy()->subDays(1),
            'contact' => 'Mario Rossi S.r.l.',
            'status' => 'xml_validated',
            'due_date' => $today->copy()->addDays(29),
            'lines' => [
                ['description' => 'Consulenza strategica mensile', 'quantity' => 1, 'unit' => 'mese', 'unit_price' => 140000, 'vat_rate' => VatRate::R22],
            ],
        ]);

        // 12: draft with split payment
        $this->createDocument('sales-draft-split', [
            'type' => 'sales',
            'number' => (string) (++$seq),
            'sequential_number' => $seq,
            'sequence_id' => $sequence->id,
            'date' => $today,
            'contact' => 'Bianchi & Verdi S.n.c.',
            'status' => 'draft',
            'due_date' => $today->copy()->addDays(30),
            'split_payment' => true,
            'vat_payability' => 'S',
            'notes' => 'Operazione soggetta a scissione dei pagamenti ex art. 17-ter DPR 633/72.',
            'lines' => [
                ['description' => 'Hosting web annuale', 'quantity' => 3, 'unit' => 'anno', 'unit_price' => 12000, 'vat_rate' => VatRate::R22],
                ['description' => 'Assistenza tecnica', 'quantity' => 5, 'unit' => 'ora', 'unit_price' => 8000, 'vat_rate' => VatRate::R10],
            ],
        ]);

        // 13: overdue unpaid
        $this->createDocument('sales-overdue', [
            'type' => 'sales',
            'number' => (string) (++$seq),
            'sequential_number' => $seq,
            'sequence_id' => $sequence->id,
            'date' => $today->copy()->subDays(50),
            'contact' => 'Luca Ferrari',
            'status' => 'sent',
            'due_date' => $today->copy()->subDays(20),
            'withholding_tax_enabled' => true,
            'withholding_tax_percent' => '20.00',
            'notes' => 'Da sollecitare: pagamento scaduto.',
            'lines' => [
                ['description' => 'Sviluppo portale clienti', 'quantity' => 1, 'unit' => 'progetto', 'unit_price' => 320000, 'vat_rate' => VatRate::R22],
            ],
        ]);

        // 14: partial overdue
        $this->createDocument('sales-partial-overdue', [
            'type' => 'sales',
            'number' => (string) (++$seq),
            'sequential_number' => $seq,
            'sequence_id' => $sequence->id,
            'date' => $today->copy()->subDays(42),
            'contact' => 'Mario Rossi S.r.l.',
            'status' => 'sent',
            'due_date' => $today->copy()->subDays(12),
            'lines' => [
                ['description' => 'Integrazione gestionale ERP', 'quantity' => 1, 'unit' => 'progetto', 'unit_price' => 450000, 'vat_rate' => VatRate::R22],
            ],
        ]);
    }

    private function seedPurchaseInvoices(): void
    {
        $today = now()->startOfDay();

        $this->createDocument('purchase-manual', [
            'type' => 'purchase',
            'number' => 'FT-'.now()->year.'-001',
            'date' => $today->copy()->subMonths(1),
            'contact' => 'Forniture Elettriche S.p.A.',
            'status' => 'sent',
            'source' => 'manual',
            'due_date' => $today->copy()->subMonths(1)->addDays(30),
            'lines' => [
                ['description' => 'Fornitura materiale elettrico', 'quantity' => 3, 'unit' => 'pz', 'unit_price' => 50000, 'vat_rate' => VatRate::R10],
            ],
        ]);

        $this->createDocument('purchase-withholding', [
            'type' => 'purchase',
            'number' => 'SLES-'.now()->year.'-0042',
            'date' => $today->copy()->subDays(20),
            'contact' => 'Studio Legale Esposito',
            'status' => 'sent',
            'source' => 'manual',
            'due_date' => $today->copy()->addDays(10),
            'withholding_tax_enabled' => true,
            'withholding_tax_percent' => '20.00',
            'lines' => [
                ['description' => 'Consulenza legale contrattuale', 'quantity' => 5, 'unit' => 'ora', 'unit_price' => 20000, 'vat_rate' => VatRate::R22],
            ],
        ]);

        $this->createDocument('purchase-sdi-received', [
            'type' => 'purchase',
            'number' => 'CS-'.now()->year.'-091',
            'date' => $today->copy()->subDays(15),
            'contact' => 'Cloud Services Ireland Ltd',
            'status' => 'sent',
            'source' => 'sdi_sync',
            'due_date' => $today->copy()->addDays(15),
            'sdi_status' => 'received',
            'sdi_received_at' => $today->copy()->subDays(14),
            'sdi_processed' => true,
            'lines' => [
                ['description' => 'Servizi cloud e hosting', 'quantity' => 1, 'unit' => 'mese', 'unit_price' => 134000, 'vat_rate' => VatRate::R22],
            ],
        ]);

        $this->createDocument('purchase-partial', [
            'type' => 'purchase',
            'number' => 'FT-'.now()->year.'-089',
            'date' => $today->copy()->subDays(27),
            'contact' => 'Forniture Elettriche S.p.A.',
            'status' => 'sent',
            'source' => 'manual',
            'due_date' => $today->copy()->addDays(3),
            'lines' => [
                ['description' => 'Componenti hardware', 'quantity' => 2, 'unit' => 'pz', 'unit_price' => 88000, 'vat_rate' => VatRate::R22],
            ],
        ]);
    }

    private function seedSelfInvoices(): void
    {
        $today = now()->startOfDay();
        $sequence = $this->resolveSequence('Autofatture', 'self_invoice', 'AUTO-{SEQ}');

        $this->createDocument('self-td17', [
            'type' => 'self_invoice',
            'number' => 'AUTO-1',
            'sequential_number' => 1,
            'sequence_id' => $sequence->id,
            'date' => $today->copy()->subDays(30),
            'contact' => 'Cloud Services Ireland Ltd',
            'status' => 'sent',
            'document_type' => 'TD17',
            'related_invoice_number' => 'RE-'.now()->year.'-0042',
            'related_invoice_date' => $today->copy()->subDays(35),
            'due_date' => $today->copy()->addDays(0),
            'lines' => [
                ['description' => 'Servizio di consulenza da fornitore UE', 'quantity' => 1, 'unit' => 'progetto', 'unit_price' => 80000, 'vat_rate' => VatRate::N6_9],
            ],
        ]);

        $this->createDocument('self-td18', [
            'type' => 'self_invoice',
            'number' => 'AUTO-2',
            'sequential_number' => 2,
            'sequence_id' => $sequence->id,
            'date' => $today->copy()->subDays(12),
            'contact' => 'Deutsches Unternehmen GmbH',
            'status' => 'sent',
            'document_type' => 'TD18',
            'related_invoice_number' => 'INV-'.now()->year.'-0010',
            'related_invoice_date' => $today->copy()->subDays(17),
            'due_date' => $today->copy()->addDays(18),
            'lines' => [
                ['description' => 'Acquisto intracomunitario hardware', 'quantity' => 4, 'unit' => 'pz', 'unit_price' => 60000, 'vat_rate' => VatRate::R22],
            ],
        ]);

        $this->createDocument('self-td19', [
            'type' => 'self_invoice',
            'number' => 'AUTO-3',
            'sequential_number' => 3,
            'sequence_id' => $sequence->id,
            'date' => $today->copy()->subDays(4),
            'contact' => 'Forniture Elettriche S.p.A.',
            'status' => 'draft',
            'document_type' => 'TD19',
            'related_invoice_number' => 'FE-'.now()->year.'-125',
            'related_invoice_date' => $today->copy()->subDays(8),
            'due_date' => $today->copy()->addDays(26),
            'lines' => [
                ['description' => 'Autofattura reverse charge beni', 'quantity' => 1, 'unit' => 'lotto', 'unit_price' => 71000, 'vat_rate' => VatRate::N6_9],
            ],
        ]);
    }

    private function seedProformas(): void
    {
        $today = now()->startOfDay();
        $sequence = $this->resolveSequence('ProForma', 'proforma', 'PRO-{SEQ}');
        $salesSequence = $this->resolveSequence('Fatture Elettroniche', 'sales', '{SEQ}');

        $converted = $this->createDocument('proforma-converted', [
            'type' => 'proforma',
            'number' => 'PRO-1',
            'sequential_number' => 1,
            'sequence_id' => $sequence->id,
            'date' => $today->copy()->subDays(45),
            'contact' => 'Mario Rossi S.r.l.',
            'status' => 'converted',
            'due_date' => $today->copy()->subDays(15),
            'withholding_tax_enabled' => true,
            'withholding_tax_percent' => '20.00',
            'lines' => [
                ['description' => 'Acconto progetto e-commerce', 'quantity' => 1, 'unit' => 'acconto', 'unit_price' => 150000, 'vat_rate' => VatRate::R22],
            ],
        ]);

        $nextSalesNumber = (int) FiscalDocument::query()
            ->where('type', 'sales')
            ->where('fiscal_year', $today->year)
            ->max('sequential_number') + 1;

        $this->createDocument('sales-from-proforma', [
            'type' => 'sales',
            'number' => (string) $nextSalesNumber,
            'sequential_number' => $nextSalesNumber,
            'sequence_id' => $salesSequence->id,
            'date' => $today->copy()->subDays(20),
            'contact' => 'Mario Rossi S.r.l.',
            'status' => 'sent',
            'proforma_id' => $converted->id,
            'due_date' => $today->copy()->addDays(10),
            'withholding_tax_enabled' => true,
            'withholding_tax_percent' => '20.00',
            'sdi_status' => 'delivered',
            'sdi_uuid' => (string) Str::uuid(),
            'sdi_sent_at' => $today->copy()->subDays(19),
            'lines' => [
                ['description' => 'Acconto progetto e-commerce', 'quantity' => 1, 'unit' => 'acconto', 'unit_price' => 150000, 'vat_rate' => VatRate::R22],
            ],
        ]);

        $this->createDocument('proforma-draft', [
            'type' => 'proforma',
            'number' => 'PRO-2',
            'sequential_number' => 2,
            'sequence_id' => $sequence->id,
            'date' => $today,
            'contact' => 'Bianchi & Verdi S.n.c.',
            'status' => 'draft',
            'due_date' => $today->copy()->addDays(15),
            'lines' => [
                ['description' => 'Workshop di discovery', 'quantity' => 1, 'unit' => 'giorno', 'unit_price' => 90000, 'vat_rate' => VatRate::R22],
            ],
        ]);

        $this->createDocument('proforma-sent', [
            'type' => 'proforma',
            'number' => 'PRO-3',
            'sequential_number' => 3,
            'sequence_id' => $sequence->id,
            'date' => $today->copy()->subDays(3),
            'contact' => 'Luca Ferrari',
            'status' => 'sent',
            'due_date' => $today->copy()->addDays(12),
            'withholding_tax_enabled' => true,
            'withholding_tax_percent' => '20.00',
            'lines' => [
                ['description' => 'Canone manutenzione annuale', 'quantity' => 1, 'unit' => 'anno', 'unit_price' => 120000, 'vat_rate' => VatRate::R22],
            ],
        ]);
    }

    private function seedCreditNotes(): void
    {
        $today = now()->startOfDay();
        $sequence = $this->resolveSequence('Note di Credito', 'credit_note', 'NC-{SEQ}');

        $this->createDocument('credit-note-1', [
            'type' => 'credit_note',
            'document_type' => 'TD04',
            'number' => 'NC-1',
            'sequential_number' => 1,
            'sequence_id' => $sequence->id,
            'date' => $today->copy()->subDays(30),
            'contact' => 'Mario Rossi S.r.l.',
            'status' => 'sent',
            'payment_status' => 'paid',
            'withholding_tax_enabled' => true,
            'withholding_tax_percent' => '20.00',
            'lines' => [
                ['description' => 'Storno parziale per attività non erogata', 'quantity' => 1, 'unit' => 'n', 'unit_price' => 30000, 'vat_rate' => VatRate::R22],
            ],
        ]);

        $this->createDocument('credit-note-2', [
            'type' => 'credit_note',
            'document_type' => 'TD04',
            'number' => 'NC-2',
            'sequential_number' => 2,
            'sequence_id' => $sequence->id,
            'date' => $today->copy()->subDays(7),
            'contact' => 'Bianchi & Verdi S.n.c.',
            'status' => 'draft',
            'lines' => [
                ['description' => 'Rettifica importo su consulenza', 'quantity' => 1, 'unit' => 'n', 'unit_price' => 18000, 'vat_rate' => VatRate::R22],
            ],
        ]);
    }

    private function seedPayments(): void
    {
        $today = now()->startOfDay();

        $this->addPayment($this->documents['sales-simple'], $this->documents['sales-simple']->net_due, $today->copy()->subDays(45), 'Bonifico ricevuto');
        $this->addPayment($this->documents['sales-mixed-vat'], $this->documents['sales-mixed-vat']->net_due, $today->copy()->subDays(20), 'Saldo fattura');
        $this->addPayment($this->documents['sales-partial-overdue'], 180000, $today->copy()->subDays(25), 'Acconto cliente');
        $this->addPayment($this->documents['purchase-manual'], $this->documents['purchase-manual']->net_due, $today->copy()->subDays(25), 'Pagamento fornitore');
        $this->addPayment($this->documents['purchase-partial'], 100000, $today->copy()->subDays(5), 'Bonifico parziale a fornitore');
        $this->addPayment($this->documents['proforma-converted'], $this->documents['proforma-converted']->net_due, $today->copy()->subDays(30), 'Incasso acconto');
        $this->addPayment($this->documents['sales-from-proforma'], $this->documents['sales-from-proforma']->net_due, $today->copy()->subDays(2), 'Saldo conversione proforma');
        $this->addPayment($this->documents['credit-note-1'], $this->documents['credit-note-1']->net_due, $today->copy()->subDays(28), 'Storno applicato');

        foreach ($this->documents as $document) {
            $document->recalculatePaymentStatus();
        }
    }

    private function seedSdiArtifacts(): void
    {
        $today = now()->startOfDay();

        $this->seedSdiOutcome('sales-sdi-delivered', 'delivered', 'Consegnata dal Sistema di Interscambio.', $today->copy()->subDays(23));
        $this->seedSdiOutcome('sales-sdi-sent', 'sent', 'Inviata allo SDI, in attesa di esito.', $today->copy()->subDays(7));
        $this->seedSdiOutcome('sales-sdi-rejected', 'rejected', 'Errore 00400: il valore del campo TipoDocumento non è corretto.', $today->copy()->subDays(5));
        $this->seedSdiOutcome('sales-from-proforma', 'delivered', 'Consegnata dal Sistema di Interscambio.', $today->copy()->subDays(18));

        EiInboundLog::create([
            'event_name' => 'supplier_invoice_received',
            'event_fingerprint' => 'dev-purchase-inbound-'.now()->year,
            'source_uuid' => 'dev-inbound-'.now()->year,
            'notification_type' => 'supplier_invoice',
            'processing_status' => 'processed',
            'attempts' => 1,
            'processed_at' => $today->copy()->subDays(14),
            'linked_fiscal_document_id' => $this->documents['purchase-sdi-received']->id,
            'raw_payload' => ['invoice_number' => $this->documents['purchase-sdi-received']->number],
        ]);
    }

    /** @param array<string, mixed> $data */
    private function createDocument(string $key, array $data): FiscalDocument
    {
        /** @var Carbon $date */
        $date = $data['date'] instanceof Carbon ? $data['date'] : Carbon::parse($data['date']);
        $contact = Contact::query()->where('name', $data['contact'])->firstOrFail();

        $document = FiscalDocument::withoutGlobalScopes()->create([
            'public_id' => (string) Str::ulid(),
            'type' => $data['type'],
            'document_type' => $data['document_type'] ?? null,
            'number' => $data['number'],
            'sequential_number' => $data['sequential_number'] ?? null,
            'sequence_id' => $data['sequence_id'] ?? null,
            'date' => $date->toDateString(),
            'fiscal_year' => $date->year,
            'contact_id' => $contact->id,
            'proforma_id' => $data['proforma_id'] ?? null,
            'related_invoice_number' => $data['related_invoice_number'] ?? null,
            'related_invoice_date' => isset($data['related_invoice_date'])
                ? ($data['related_invoice_date'] instanceof Carbon
                    ? $data['related_invoice_date']->toDateString()
                    : Carbon::parse($data['related_invoice_date'])->toDateString())
                : null,
            'status' => $data['status'],
            'payment_status' => $data['payment_status'] ?? 'unpaid',
            'due_date' => isset($data['due_date'])
                ? ($data['due_date'] instanceof Carbon ? $data['due_date']->toDateString() : Carbon::parse($data['due_date'])->toDateString())
                : null,
            'payment_method' => $data['payment_method'] ?? 'MP05',
            'payment_terms' => $data['payment_terms'] ?? 'TP02',
            'bank_name' => $data['bank_name'] ?? null,
            'bank_iban' => $data['bank_iban'] ?? null,
            'notes' => $data['notes'] ?? null,
            'source' => $data['source'] ?? 'manual',
            'withholding_tax_enabled' => $data['withholding_tax_enabled'] ?? false,
            'withholding_tax_percent' => $data['withholding_tax_percent'] ?? null,
            'split_payment' => $data['split_payment'] ?? false,
            'vat_payability' => $data['vat_payability'] ?? 'I',
            'stamp_duty_applied' => $data['stamp_duty_applied'] ?? false,
            'stamp_duty_amount' => $data['stamp_duty_amount'] ?? null,
            'stamp_duty_charged_to_customer' => $data['stamp_duty_charged_to_customer'] ?? true,
            'fund_enabled' => $data['fund_enabled'] ?? false,
            'fund_type' => $data['fund_type'] ?? null,
            'fund_percent' => $data['fund_percent'] ?? null,
            'fund_vat_rate' => $data['fund_vat_rate'] ?? null,
            'fund_has_deduction' => $data['fund_has_deduction'] ?? false,
            'sdi_status' => $data['sdi_status'] ?? null,
            'sdi_uuid' => $data['sdi_uuid'] ?? null,
            'sdi_sent_at' => $data['sdi_sent_at'] ?? null,
            'sdi_message' => $data['sdi_message'] ?? null,
            'sdi_received_at' => $data['sdi_received_at'] ?? null,
            'sdi_processed' => $data['sdi_processed'] ?? false,
            'created_at' => $date,
            'updated_at' => $date,
        ]);

        foreach ($data['lines'] as $line) {
            /** @var VatRate $vatRate */
            $vatRate = $line['vat_rate'];
            $quantity = (float) ($line['quantity'] ?? 1);
            $unitPrice = (int) $line['unit_price'];

            FiscalDocumentLine::create([
                'fiscal_document_id' => $document->id,
                'description' => $line['description'],
                'quantity' => $quantity,
                'unit_of_measure' => $line['unit'] ?? null,
                'unit_price' => $unitPrice,
                'vat_rate' => $vatRate->value,
                'total' => (int) round($unitPrice * $quantity),
            ]);
        }

        $document->calculateTotals();
        $document->refresh();
        $this->documents[$key] = $document;

        return $document;
    }

    private function addPayment(FiscalDocument $document, int $amount, Carbon $paidAt, string $reference): void
    {
        Payment::create([
            'fiscal_document_id' => $document->id,
            'amount' => $amount,
            'paid_at' => $paidAt->toDateString(),
            'payment_method' => 'MP05',
            'reference' => $reference,
        ]);
    }

    private function seedSdiOutcome(string $documentKey, string $status, string $message, Carbon $occurredAt): void
    {
        $document = $this->documents[$documentKey];

        $log = EiOutboundLog::create([
            'fiscal_document_id' => $document->id,
            'source_uuid' => 'dev-'.$documentKey,
            'event_type' => 'outcome',
            'status' => $status,
            'message' => $message,
            'raw_payload' => ['status' => $status],
        ]);

        $document->forceFill([
            'sdi_status' => $status,
            'sdi_message' => $message,
            'sdi_sent_at' => $occurredAt,
        ])->save();

        SdiOutboundSubmission::create([
            'fiscal_document_id' => $document->id,
            'idempotency_key' => 'dev-'.$documentKey,
            'provider' => 'openapi',
            'status' => $status === 'rejected' ? 'provider_rejected' : 'completed',
            'xml_sha256' => hash('sha256', $documentKey),
            'business_fingerprint' => hash('sha256', 'dev-business'),
            'provider_uuid' => (string) $log->id,
            'provider_accepted_at' => $occurredAt,
            'completed_at' => $occurredAt,
            'reconciled_at' => $occurredAt,
        ]);
    }

    /** @return array<string, mixed> */
    private function contact(
        string $name,
        ?string $vatNumber,
        ?string $taxCode,
        string $email,
        string $address,
        string $city,
        string $postalCode,
        ?string $province,
        bool $customer,
        bool $supplier,
        Carbon $now,
        ?string $sdiCode = null,
        string $country = 'IT',
        ?string $pec = null,
    ): array {
        return [
            'name' => $name,
            'vat_number' => $vatNumber,
            'tax_code' => $taxCode,
            'email' => $email,
            'address' => $address,
            'city' => $city,
            'postal_code' => $postalCode,
            'province' => $province,
            'country' => $country,
            'country_code' => $country,
            'sdi_code' => $sdiCode,
            'pec' => $pec,
            'is_customer' => $customer,
            'is_supplier' => $supplier,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    private function resolveSequence(string $name, string $type, string $pattern): Sequence
    {
        return Sequence::firstOrCreate(
            ['name' => $name, 'type' => $type],
            ['pattern' => $pattern, 'is_system' => true]
        );
    }
}
