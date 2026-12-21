<?php

use App\Http\Controllers\Api\AtecoSearchController;
use App\Http\Controllers\BackupDownloadController;
use App\Http\Controllers\BackupFilesDownloadController;
use App\Http\Controllers\CompanySettingsController;
use App\Http\Controllers\CreditNotesController;
use App\Http\Controllers\DailyReceiptExportController;
use App\Http\Controllers\EmailSettingsController;
use App\Http\Controllers\F24AttachmentController;
use App\Http\Controllers\InvoiceSettingsController;
use App\Http\Controllers\OpenApiWebhookController;
use App\Http\Controllers\ProformaInvoicesController;
use App\Http\Controllers\PurchaseInvoicesController;
use App\Http\Controllers\SalesInvoicesController;
use App\Http\Controllers\SelfInvoicesController;
use App\Http\Controllers\ServicesController;
use App\Services\PostHogTelemetryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Root redirects to login (landing page is on the separate fatturino-web site)
Route::redirect('/', '/login');

// The middleware authenticates and validates this provider callback before any persistence.
Route::post('/api/v1/openapi/webhook', [OpenApiWebhookController::class, 'handle'])
    ->middleware('openapi.webhook')
    ->name('openapi.webhook');

// Guest-only routes
Route::middleware('guest')->group(function () {
    Route::livewire('/login', 'pages::auth.login')->name('login');
    Route::livewire('/setup', 'pages::setup')->name('setup');
});

// Authenticated routes
Route::middleware('auth')->group(function () {
    Route::livewire('/dashboard', 'pages::dashboard')->name('dashboard');

    Route::post('/fiscal-year', function (Request $request) {
        $request->validate(['year' => 'required|integer|min:2000|max:'.(now()->year + 1)]);
        session(['fiscal_year' => (int) $request->year]);

        return back();
    })->name('fiscal-year.update');

    Route::post('/locale', function (Request $request) {
        $validated = $request->validate([
            'locale' => ['required', 'string', 'in:'.implode(',', config('app.available_locales', ['it', 'en']))],
        ]);

        $request->user()->update(['preferred_locale' => $validated['locale']]);

        return back();
    })->name('locale.update');

    // Contacts
    Route::livewire('/contacts', 'pages::contacts.index')->name('contacts.index');
    Route::livewire('/contacts/create', 'pages::contacts.create')->name('contacts.create')
        ->defaults('title', 'Nuovo Contatto')
        ->defaults('breadcrumbs', [['label' => 'Contatti', 'url' => '/contacts'], ['label' => 'Nuovo']]);
    Route::livewire('/contacts/{contact}/edit', 'pages::contacts.edit')->name('contacts.edit')
        ->defaults('title', 'Modifica Contatto')
        ->defaults('breadcrumbs', [['label' => 'Contatti', 'url' => '/contacts'], ['label' => 'Modifica']]);

    // Sales Invoices
    Route::livewire('/sell-invoices', 'pages::documents.index')->name('sell-invoices.index')->defaults('type', 'sales');
    Route::livewire('/sell-invoices/create', 'pages::documents.sales.form')->name('sell-invoices.create')
        ->defaults('title', 'Nuova Fattura')
        ->defaults('breadcrumbs', [['label' => 'Fatture di Vendita', 'url' => '/sell-invoices'], ['label' => 'Nuova']]);
    Route::post('/sell-invoices', [SalesInvoicesController::class, 'store'])->name('sell-invoices.store');
    Route::livewire('/sell-invoices/{invoice}/edit', 'pages::documents.sales.form')->name('sell-invoices.edit')
        ->defaults('title', 'Modifica Fattura')
        ->defaults('breadcrumbs', [['label' => 'Fatture di Vendita', 'url' => '/sell-invoices'], ['label' => 'Modifica']]);
    Route::put('/sell-invoices/{invoice}', [SalesInvoicesController::class, 'update'])->name('sell-invoices.update');
    Route::get('/sell-invoices/{invoice}/xml', [SalesInvoicesController::class, 'downloadXml'])->name('sell-invoices.download-xml');
    Route::get('/sell-invoices/{invoice}/pdf', [SalesInvoicesController::class, 'downloadPdf'])->name('sell-invoices.download-pdf');
    Route::post('/sell-invoices/{invoice}/validate-xml', [SalesInvoicesController::class, 'validateXml'])->name('sell-invoices.validate-xml');
    Route::post('/sell-invoices/{invoice}/send-sdi', [SalesInvoicesController::class, 'sendToSdi'])->name('sell-invoices.send-sdi');
    Route::get('/sell-invoices/{invoice}/email-preview', [SalesInvoicesController::class, 'emailPreview'])->name('sell-invoices.email-preview');
    Route::post('/sell-invoices/{invoice}/send-email', [SalesInvoicesController::class, 'sendEmail'])->name('sell-invoices.send-email');
    Route::get('/sell-invoices/{invoice}/payment-reminder-preview', [SalesInvoicesController::class, 'paymentReminderPreview'])->name('sell-invoices.payment-reminder-preview');
    Route::post('/sell-invoices/{invoice}/send-payment-reminder', [SalesInvoicesController::class, 'sendPaymentReminder'])->name('sell-invoices.send-payment-reminder');
    Route::post('/sell-invoices/{invoice}/payments', [SalesInvoicesController::class, 'recordPayment'])->name('sell-invoices.record-payment');
    Route::put('/sell-invoices/{invoice}/payments/{payment}', [SalesInvoicesController::class, 'updatePayment'])
        ->whereNumber('payment')
        ->name('sell-invoices.update-payment');
    Route::delete('/sell-invoices/{invoice}/payments/{payment}', [SalesInvoicesController::class, 'deletePayment'])
        ->whereNumber('payment')
        ->name('sell-invoices.delete-payment');

    // Purchase Invoices
    Route::livewire('/purchase-invoices', 'pages::documents.index')->name('purchase-invoices.index')->defaults('type', 'purchase');
    Route::livewire('/purchase-invoices/{purchaseInvoice}/edit', 'pages::documents.purchase.form')->name('purchase-invoices.edit')
        ->defaults('title', 'Modifica Fattura di Acquisto')
        ->defaults('breadcrumbs', [['label' => 'Fatture di Acquisto', 'url' => '/purchase-invoices'], ['label' => 'Modifica']]);
    Route::put('/purchase-invoices/{purchaseInvoice}', [PurchaseInvoicesController::class, 'update'])->name('purchase-invoices.update');
    Route::post('/purchase-invoices/{purchaseInvoice}/payments', [PurchaseInvoicesController::class, 'recordPayment'])->name('purchase-invoices.record-payment');
    Route::put('/purchase-invoices/{purchaseInvoice}/payments/{payment}', [PurchaseInvoicesController::class, 'updatePayment'])
        ->whereNumber('payment')
        ->name('purchase-invoices.update-payment');
    Route::delete('/purchase-invoices/{purchaseInvoice}/payments/{payment}', [PurchaseInvoicesController::class, 'deletePayment'])
        ->whereNumber('payment')
        ->name('purchase-invoices.delete-payment');

    // Self Invoices
    Route::livewire('/self-invoices', 'pages::documents.index')->name('self-invoices.index')->defaults('type', 'self');
    Route::livewire('/self-invoices/create', 'pages::documents.self-invoice.form')->name('self-invoices.create')
        ->defaults('title', 'Nuova Autofattura')
        ->defaults('breadcrumbs', [['label' => 'Autofatture', 'url' => '/self-invoices'], ['label' => 'Nuova']]);
    Route::post('/self-invoices', [SelfInvoicesController::class, 'store'])->name('self-invoices.store');
    Route::livewire('/self-invoices/{selfInvoice}/edit', 'pages::documents.self-invoice.form')->name('self-invoices.edit')
        ->defaults('title', 'Modifica Autofattura')
        ->defaults('breadcrumbs', [['label' => 'Autofatture', 'url' => '/self-invoices'], ['label' => 'Modifica']]);
    Route::put('/self-invoices/{selfInvoice}', [SelfInvoicesController::class, 'update'])->name('self-invoices.update');
    Route::post('/self-invoices/{selfInvoice}/reverse', [SelfInvoicesController::class, 'reverse'])->name('self-invoices.reverse');
    Route::get('/self-invoices/{selfInvoice}/xml', [SelfInvoicesController::class, 'downloadXml'])->name('self-invoices.download-xml');
    Route::get('/self-invoices/{selfInvoice}/pdf', [SelfInvoicesController::class, 'downloadPdf'])->name('self-invoices.download-pdf');
    Route::post('/self-invoices/{selfInvoice}/validate-xml', [SelfInvoicesController::class, 'validateXml'])->name('self-invoices.validate-xml');
    Route::post('/self-invoices/{selfInvoice}/send-sdi', [SelfInvoicesController::class, 'sendToSdi'])->name('self-invoices.send-sdi');
    Route::post('/self-invoices/{selfInvoice}/payments', [SelfInvoicesController::class, 'recordPayment'])->name('self-invoices.record-payment');
    Route::put('/self-invoices/{selfInvoice}/payments/{payment}', [SelfInvoicesController::class, 'updatePayment'])
        ->whereNumber('payment')
        ->name('self-invoices.update-payment');
    Route::delete('/self-invoices/{selfInvoice}/payments/{payment}', [SelfInvoicesController::class, 'deletePayment'])
        ->whereNumber('payment')
        ->name('self-invoices.delete-payment');

    // Credit Notes
    Route::livewire('/credit-notes', 'pages::documents.index')->name('credit-notes.index')->defaults('type', 'credit');
    Route::livewire('/credit-notes/create', 'pages::documents.credit-note.form')->name('credit-notes.create')
        ->defaults('title', 'Nuova Nota di Credito')
        ->defaults('breadcrumbs', [['label' => 'Note di Credito', 'url' => '/credit-notes'], ['label' => 'Nuova']]);
    Route::post('/credit-notes', [CreditNotesController::class, 'store'])->name('credit-notes.store');
    Route::livewire('/credit-notes/{creditNote}/edit', 'pages::documents.credit-note.form')->name('credit-notes.edit')
        ->defaults('title', 'Modifica Nota di Credito')
        ->defaults('breadcrumbs', [['label' => 'Note di Credito', 'url' => '/credit-notes'], ['label' => 'Modifica']]);
    Route::put('/credit-notes/{creditNote}', [CreditNotesController::class, 'update'])->name('credit-notes.update');
    Route::get('/credit-notes/{creditNote}/xml', [CreditNotesController::class, 'downloadXml'])->name('credit-notes.download-xml');
    Route::post('/credit-notes/{creditNote}/validate-xml', [CreditNotesController::class, 'validateXml'])->name('credit-notes.validate-xml');
    Route::post('/credit-notes/{creditNote}/send-sdi', [CreditNotesController::class, 'sendToSdi'])->name('credit-notes.send-sdi');
    Route::get('/credit-notes/{creditNote}/email-preview', [CreditNotesController::class, 'emailPreview'])->name('credit-notes.email-preview');
    Route::post('/credit-notes/{creditNote}/send-email', [CreditNotesController::class, 'sendEmail'])->name('credit-notes.send-email');

    // Proforma
    Route::livewire('/proforma', 'pages::documents.index')->name('proforma.index')->defaults('type', 'proforma');
    Route::livewire('/proforma/create', 'pages::documents.proforma.form')->name('proforma.create')
        ->defaults('title', 'Nuova Proforma')
        ->defaults('breadcrumbs', [['label' => 'Proforma', 'url' => '/proforma'], ['label' => 'Nuova']]);
    Route::post('/proforma', [ProformaInvoicesController::class, 'store'])->name('proforma.store');
    Route::livewire('/proforma/{proformaInvoice}/edit', 'pages::documents.proforma.form')->name('proforma.edit')
        ->defaults('title', 'Modifica Proforma')
        ->defaults('breadcrumbs', [['label' => 'Proforma', 'url' => '/proforma'], ['label' => 'Modifica']]);
    Route::put('/proforma/{proformaInvoice}', [ProformaInvoicesController::class, 'update'])->name('proforma.update');
    Route::post('/proforma/{proformaInvoice}/convert', [ProformaInvoicesController::class, 'convert'])->name('proforma.convert');
    Route::get('/proforma/{proformaInvoice}/pdf', [ProformaInvoicesController::class, 'downloadPdf'])->name('proforma.download-pdf');
    Route::get('/proforma/{proformaInvoice}/email-preview', [ProformaInvoicesController::class, 'emailPreview'])->name('proforma.email-preview');
    Route::post('/proforma/{proformaInvoice}/send-email', [ProformaInvoicesController::class, 'sendEmail'])->name('proforma.send-email');

    // F24 tax payments (manual tracking)
    Route::livewire('/f24', 'pages::f24.index')->name('f24.index');
    Route::livewire('/f24/create', 'pages::f24.form')->name('f24.create')
        ->defaults('title', 'Nuovo versamento F24')
        ->defaults('breadcrumbs', [['label' => 'Versamenti F24', 'url' => '/f24'], ['label' => 'Nuovo']]);
    Route::livewire('/f24/import', 'pages::f24.import')->name('f24.import')
        ->defaults('title', 'Importa F24')
        ->defaults('breadcrumbs', [['label' => 'Versamenti F24', 'url' => '/f24'], ['label' => 'Importa']]);
    Route::livewire('/f24/{f24Payment}/edit', 'pages::f24.form')->name('f24.edit')
        ->defaults('title', 'Modifica versamento F24')
        ->defaults('breadcrumbs', [['label' => 'Versamenti F24', 'url' => '/f24'], ['label' => 'Modifica']]);
    Route::get('/f24/attachment', F24AttachmentController::class)->name('f24.attachment');

    // Daily receipts register (local tracking + CSV export)
    Route::livewire('/receipts', 'pages::receipts.index')->name('receipts.index');
    Route::livewire('/receipts/create', 'pages::receipts.form')->name('receipts.create')
        ->defaults('title', 'Nuova chiusura corrispettivi')
        ->defaults('breadcrumbs', [['label' => 'Corrispettivi', 'url' => '/receipts'], ['label' => 'Nuova']]);
    Route::get('/receipts/export', DailyReceiptExportController::class)->name('receipts.export');
    Route::livewire('/receipts/{dailyReceipt}/edit', 'pages::receipts.form')->name('receipts.edit')
        ->defaults('title', 'Modifica chiusura corrispettivi')
        ->defaults('breadcrumbs', [['label' => 'Corrispettivi', 'url' => '/receipts'], ['label' => 'Modifica']]);

    // Sequences
    Route::livewire('/sequences', 'pages::settings.sequences')->name('sequences.index')->defaults('title', 'Sequenze');

    // Settings
    Route::livewire('/company-settings', 'pages::settings.company')->name('settings.company')->defaults('title', 'Dati Azienda');
    Route::get('/company-settings/ateco/search', AtecoSearchController::class)
        ->middleware('throttle:60,1')
        ->name('settings.company.ateco.search');
    Route::get('/company-settings/logo', [CompanySettingsController::class, 'logo'])->name('settings.company.logo');
    Route::put('/company-settings', [CompanySettingsController::class, 'update'])->middleware('capability:edit-company-settings')->name('settings.company.update');
    Route::livewire('/invoice-settings', 'pages::settings.invoice')->name('settings.invoice')->defaults('title', 'Impostazioni Fatture');
    Route::put('/invoice-settings', [InvoiceSettingsController::class, 'update'])->middleware('capability:edit-invoice-settings')->name('settings.invoice.update');
    Route::livewire('/email-settings', 'pages::settings.email')->name('settings.email')->defaults('title', 'Template Email');
    Route::put('/email-settings', [EmailSettingsController::class, 'update'])->middleware('capability:edit-email-settings')->name('settings.email.update');
    Route::post('/email-settings/test', [EmailSettingsController::class, 'testConnection'])
        ->middleware('capability:edit-email-settings')
        ->name('settings.email.test');
    Route::livewire('/services', 'pages::settings.services')->name('settings.services')->defaults('title', 'Servizi');
    Route::livewire('/advanced', 'pages::settings.advanced')->name('settings.advanced')->defaults('title', 'Avanzate');
    Route::put('/services/backup', [ServicesController::class, 'updateBackup'])->middleware('capability:manage-backup-settings')->name('settings.services.backup');
    Route::post('/services/test-connection', [ServicesController::class, 'testConnection'])
        ->middleware('capability:manage-backup-settings')
        ->name('settings.services.test');
    Route::get('/services/backups/files/download', BackupFilesDownloadController::class)
        ->middleware('capability:manage-backup-settings')
        ->name('settings.services.backups.files.download');
    Route::get('/services/backups/{filename}/download', BackupDownloadController::class)
        ->where('filename', '[\w.\-]+\.zip')
        ->middleware('capability:manage-backup-settings')
        ->name('settings.services.backups.download');
    Route::livewire('/imports', 'pages::imports.index')->name('imports.index')->defaults('title', 'Import');

    // Electronic Invoice
    Route::livewire('/electronic-invoice-settings', 'pages::settings.openapi')->name('settings.openapi')->defaults('title', 'Fatturazione Elettronica');
    Route::livewire('/mcp-connections', 'pages::settings.mcp')->name('settings.mcp')->defaults('title', 'Connessioni MCP');
    Route::livewire('/api-keys', 'pages::settings.api-keys')->name('settings.api-keys')->defaults('title', 'Chiavi API');

    // Logout
    Route::post('/logout', function () {
        app(PostHogTelemetryService::class)->capture('user_logged_out', [], request()->user());
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');
});
