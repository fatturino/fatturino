<?php

use App\Contracts\EnvironmentCapabilities;
use App\Services\DocumentMailer;
use App\Settings\CompanySettings;
use App\Settings\EmailSettings;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::app')] class extends Component {
    public string $mail_provider = 'smtp';

    public string $smtp_host = '';

    public string $smtp_port = '';

    public string $smtp_username = '';

    public string $smtp_password = '';

    public string $smtp_encryption = '';

    public string $scaleway_tem_region = 'fr-par';

    public string $scaleway_tem_project_id = '';

    public string $scaleway_tem_secret_key = '';

    public string $from_address = '';

    public string $from_name = '';

    public string $template_sales_subject = '';

    public string $template_sales_body = '';

    public string $template_payment_reminder_upcoming_subject = '';

    public string $template_payment_reminder_upcoming_body = '';

    public string $template_payment_reminder_overdue_subject = '';

    public string $template_payment_reminder_overdue_body = '';

    public string $template_payment_reminder_open_subject = '';

    public string $template_payment_reminder_open_body = '';

    public bool $auto_send_sales = false;

    public string $template_proforma_subject = '';

    public string $template_proforma_body = '';

    public bool $auto_send_proforma = false;

    public function mount(EmailSettings $settings): void
    {
        foreach (array_diff(array_keys($this->rules()), $this->secretFields()) as $field) {
            $this->{$field} = $settings->{$field} ?? (is_bool($this->{$field}) ? false : '');
        }
    }

    public function save(EmailSettings $settings): void
    {
        $this->ensureAllowed();
        $validated = $this->validate();
        $secrets = collect($this->secretFields())->mapWithKeys(fn ($field) => [$field => $validated[$field] ?? null]);
        foreach ($this->secretFields() as $field) {
            unset($validated[$field]);
        }
        $settings->fill($validated);
        foreach ($secrets as $field => $value) {
            if (filled($value)) {
                $settings->{$field} = $value;
            }
        }
        $settings->save();
        session()->flash('success', 'Impostazioni email salvate.');
    }

    public function testConnection(EmailSettings $settings): void
    {
        try {
            $data = $this->smtpManagedByEnv() ? $this->validate(collect($this->rules())->only(['from_address', 'from_name'])->all()) : $this->validate();
            $temporary = clone $settings;
            $temporary->fill($data);
            foreach ($this->secretFields() as $field) {
                if (! filled($data[$field] ?? null)) {
                    $temporary->{$field} = $settings->{$field};
                }
            }
            $error = (new DocumentMailer($temporary, app(CompanySettings::class)))->testConnection();
            if ($error) {
                throw new RuntimeException($error);
            }
            session()->flash('success', 'Connessione email riuscita.');
        } catch (Throwable $exception) {
            Log::warning('Email connection test failed.', ['exception' => $exception]);
            $this->addError('smtp', 'Impossibile verificare la connessione email. Controlla i dati configurati.');
        }
    }

    protected function rules(): array
    {
        $rules = ['from_address' => 'nullable|email', 'from_name' => 'nullable|string', 'template_sales_subject' => 'nullable|string', 'template_sales_body' => 'nullable|string', 'template_payment_reminder_upcoming_subject' => 'nullable|string', 'template_payment_reminder_upcoming_body' => 'nullable|string', 'template_payment_reminder_overdue_subject' => 'nullable|string', 'template_payment_reminder_overdue_body' => 'nullable|string', 'template_payment_reminder_open_subject' => 'nullable|string', 'template_payment_reminder_open_body' => 'nullable|string', 'auto_send_sales' => 'boolean', 'template_proforma_subject' => 'nullable|string', 'template_proforma_body' => 'nullable|string', 'auto_send_proforma' => 'boolean'];

        return $this->smtpManagedByEnv() ? $rules : array_merge($rules, ['mail_provider' => 'required|in:smtp,scaleway_tem', 'smtp_host' => 'nullable|string', 'smtp_port' => 'nullable|string', 'smtp_username' => 'nullable|string', 'smtp_password' => 'nullable|string', 'smtp_encryption' => 'nullable|string', 'scaleway_tem_region' => 'nullable|string', 'scaleway_tem_project_id' => 'nullable|string', 'scaleway_tem_secret_key' => 'nullable|string']);
    }

    public function smtpManagedByEnv(): bool
    {
        return (bool) config('email.managed_by_env', false);
    }

    public function hideManagedInfraNotice(): bool
    {
        return (bool) config('cloud.enabled') && $this->smtpManagedByEnv();
    }

    private function secretFields(): array
    {
        return ['smtp_password', 'scaleway_tem_secret_key'];
    }

    private function ensureAllowed(): void
    {
        abort_unless(app(EnvironmentCapabilities::class)->can('edit-email-settings'), 403, 'Operazione non consentita in questa modalità.');
    }
};
?>
<x-slot:header>
    <div>
        <p class="text-xs font-bold uppercase tracking-[.12em] text-content-muted">Configurazione</p>
        <h1 class="text-lg font-bold text-content">Template email</h1>
    </div>
</x-slot:header>

<form wire:submit="save" class="space-y-6">
    @if(session('success'))
        <x-alert variant="success">{{ session('success') }}</x-alert>
    @endif
    @error('smtp')
        <x-alert variant="danger">{{ $message }}</x-alert>
    @enderror

    <div class="grid gap-6 lg:grid-cols-2">
        @unless($this->hideManagedInfraNotice())
            <x-settings.panel title="Provider invio email">
                @if($this->smtpManagedByEnv())
                    <p class="text-sm font-semibold text-content">{{ __('app.settings.email.smtp_managed_by_env_title') }}</p>
                    <p class="mt-1 text-sm text-content-muted">{{ __('app.settings.email.smtp_managed_by_env_description') }}</p>
                @else
                    <div class="space-y-4">
                        <x-select label="Provider" wire:model.live="mail_provider" :options="['smtp' => 'SMTP', 'scaleway_tem' => 'Scaleway TEM']" />
                        @if($mail_provider === 'scaleway_tem')
                            <x-settings.input wire:model="scaleway_tem_region" label="Regione"/>
                            <x-settings.input wire:model="scaleway_tem_project_id" label="Project ID"/>
                            <x-settings.input wire:model="scaleway_tem_secret_key" type="password" label="Secret key" placeholder="Lascia vuoto per mantenere quella attuale"/>
                        @else
                            <x-settings.input wire:model="smtp_host" label="Host"/>
                            <div class="grid grid-cols-2 gap-4">
                                <x-settings.input wire:model="smtp_port" label="Porta"/>
                                <x-select label="Crittografia" wire:model="smtp_encryption" :options="['' => 'Nessuna', 'tls' => 'TLS', 'ssl' => 'SSL']" />
                            </div>
                            <x-settings.input wire:model="smtp_username" label="Username"/>
                            <x-settings.input wire:model="smtp_password" type="password" label="Password" placeholder="Lascia vuoto per mantenere quella attuale"/>
                        @endif
                    </div>
                @endif
            </x-settings.panel>
        @endunless

        <x-settings.panel title="Mittente">
            <div class="space-y-4">
                <x-settings.input wire:model="from_address" type="email" label="Indirizzo Reply-To"/>
                <x-settings.input wire:model="from_name" label="Nome visualizzato"/>
                @if(! $this->smtpManagedByEnv())
                    <x-button label="Test connessione" wire:click="testConnection" variant="secondary" size="cta" spinner="testConnection" />
                @endif
            </div>
        </x-settings.panel>

        <x-settings.panel title="Template fatture di vendita">
            <div class="space-y-4">
                <x-settings.input wire:model="template_sales_subject" label="Oggetto"/>
                <x-textarea wire:model="template_sales_body" label="Corpo" :rows="10" />
                <p class="text-xs text-content-muted">{{ __('app.email.placeholders_hint') }}</p>
                <label class="flex gap-2 text-sm text-content"><input wire:model="auto_send_sales" type="checkbox" class="size-4 rounded border-border text-primary focus:ring-primary/20"> Invio automatico</label>
            </div>
        </x-settings.panel>

        <x-settings.panel title="Template solleciti di pagamento" subtitle="I solleciti si preparano e inviano manualmente dalla lista fatture o dalla dashboard." class="lg:col-span-2">
            <div class="grid gap-6 lg:grid-cols-3">
                <div class="space-y-4">
                    <h3 class="text-sm font-semibold text-content">Fattura in scadenza</h3>
                    <x-settings.input wire:model="template_payment_reminder_upcoming_subject" label="Oggetto"/>
                    <x-textarea wire:model="template_payment_reminder_upcoming_body" label="Corpo" :rows="10" />
                </div>
                <div class="space-y-4">
                    <h3 class="text-sm font-semibold text-content">Fattura scaduta</h3>
                    <x-settings.input wire:model="template_payment_reminder_overdue_subject" label="Oggetto"/>
                    <x-textarea wire:model="template_payment_reminder_overdue_body" label="Corpo" :rows="10" />
                </div>
                <div class="space-y-4">
                    <h3 class="text-sm font-semibold text-content">Fattura senza scadenza</h3>
                    <x-settings.input wire:model="template_payment_reminder_open_subject" label="Oggetto"/>
                    <x-textarea wire:model="template_payment_reminder_open_body" label="Corpo" :rows="10" />
                </div>
            </div>
            <p class="mt-4 text-xs text-content-muted">Variabili disponibili: {CLIENTE}, {NUMERO_DOCUMENTO}, {IMPORTO_RESIDUO}, {DATA_SCADENZA}, {AZIENDA}, {EMAIL_CLIENTE}.</p>
        </x-settings.panel>

        <x-settings.panel title="Template proforma">
            <div class="space-y-4">
                <x-settings.input wire:model="template_proforma_subject" label="Oggetto"/>
                <x-textarea wire:model="template_proforma_body" label="Corpo" :rows="10" />
                <p class="text-xs text-content-muted">{{ __('app.email.placeholders_hint') }}</p>
                <label class="flex gap-2 text-sm text-content"><input wire:model="auto_send_proforma" type="checkbox" class="size-4 rounded border-border text-primary focus:ring-primary/20"> Invio automatico</label>
            </div>
        </x-settings.panel>
    </div>

    @if(app(EnvironmentCapabilities::class)->can('edit-email-settings'))
        <x-button type="submit" label="Salva impostazioni" size="cta" spinner="save" />
    @else
        <p class="text-sm text-content-muted">Configurazione in sola lettura.</p>
    @endif
</form>
