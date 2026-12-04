<?php

use App\Contracts\EnvironmentCapabilities;
use App\Services\BackupArchiveService;
use App\Services\PostHogTelemetryService;
use App\Settings\BackupSettings;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::app')] class extends Component {
    public bool $enabled = false;

    public string $frequency = 'daily';

    public string $time = '02:00';

    public int $day_of_week = 1;

    public int $day_of_month = 1;

    public string $aws_access_key_id = '';

    public string $aws_secret_access_key = '';

    public string $aws_default_region = '';

    public string $aws_bucket = '';

    public string $aws_endpoint = '';

    public bool $aws_use_path_style_endpoint = false;

    /** @var list<array{filename: string, date_label: string, size_bytes: int}> */
    public array $archives = [];

    public ?string $archivesError = null;

    public function mount(BackupSettings $settings, BackupArchiveService $backups): void
    {
        foreach ($this->persistedFields() as $field) {
            $this->{$field} = $settings->{$field} ?? (is_bool($this->{$field}) ? false : '');
        }
        if ($this->managedByEnv()) {
            $this->loadArchives($backups);
        }
    }

    public function save(BackupSettings $settings): void
    {
        $this->ensureAllowed();
        $validated = $this->validate();
        $secret = $validated['aws_secret_access_key'] ?? null;
        unset($validated['aws_secret_access_key']);
        $settings->fill($validated);
        if (filled($secret)) {
            $settings->aws_secret_access_key = $secret;
        }
        $settings->save();
        session()->flash('success', __('app.settings.services.backup.saved'));
    }

    public function testConnection(BackupSettings $settings): void
    {
        try {
            $this->validate();
            Storage::build(['driver' => 's3', 'key' => $this->aws_access_key_id, 'secret' => filled($this->aws_secret_access_key) ? $this->aws_secret_access_key : $settings->aws_secret_access_key, 'region' => $this->aws_default_region, 'bucket' => $this->aws_bucket, 'endpoint' => $this->aws_endpoint ?: null, 'use_path_style_endpoint' => $this->aws_use_path_style_endpoint])->files('/');
            app(PostHogTelemetryService::class)->capture('service_connection_tested', ['service' => 's3', 'success' => true], request()->user());
            session()->flash('success', __('app.settings.services.backup.connection_success'));
        } catch (Throwable $exception) {
            Log::warning('S3 connection test failed.', ['exception' => $exception]);
            app(PostHogTelemetryService::class)->capture('service_connection_tested', ['service' => 's3', 'success' => false], request()->user());
            $this->addError('s3', __('app.settings.services.backup.connection_error'));
        }
    }

    protected function rules(): array
    {
        $rules = ['enabled' => 'boolean', 'frequency' => 'required|in:daily,weekly,monthly', 'time' => 'required', 'day_of_week' => 'required_if:frequency,weekly|integer|between:0,6', 'day_of_month' => 'required_if:frequency,monthly|integer|between:1,28', 'aws_endpoint' => 'nullable|url', 'aws_use_path_style_endpoint' => 'boolean'];

        return $this->enabled ? array_merge($rules, ['aws_access_key_id' => 'required|string', 'aws_secret_access_key' => 'nullable|string', 'aws_default_region' => 'required|string', 'aws_bucket' => 'required|string']) : $rules;
    }

    private function persistedFields(): array
    {
        return ['enabled', 'frequency', 'time', 'day_of_week', 'day_of_month', 'aws_access_key_id', 'aws_default_region', 'aws_bucket', 'aws_endpoint', 'aws_use_path_style_endpoint'];
    }

    public function managedByEnv(): bool
    {
        return (bool) config('backup.managed_by_env');
    }

    public function hideManagedInfraNotice(): bool
    {
        return (bool) config('cloud.enabled') && $this->managedByEnv();
    }

    private function loadArchives(BackupArchiveService $backups): void
    {
        try {
            $this->archives = $backups->list()->all();
            $this->archivesError = null;
        } catch (Throwable $exception) {
            Log::warning('Unable to list managed backups.', ['exception' => $exception]);
            $this->archives = [];
            $this->archivesError = __('app.settings.services.backup.archives_error');
        }
    }

    private function ensureAllowed(): void
    {
        abort_unless(app(EnvironmentCapabilities::class)->can('manage-backup-settings'), 403, 'Operazione non consentita in questa modalità.');
    }
};
?>
<x-slot:header>
    <div>
        <p class="text-xs font-bold uppercase tracking-[.12em] text-content-muted">{{ __('app.settings.services.title') }}</p>
        <h1 class="text-lg font-bold text-content">{{ __('app.settings.services.backup.title') }}</h1>
    </div>
</x-slot:header>

<section class="max-w-2xl space-y-6">
    @unless($this->hideManagedInfraNotice())
        <x-settings.panel :title="__('app.settings.services.backup.title')">
            @if(session('success'))
                <x-alert variant="success" class="mb-4">{{ session('success') }}</x-alert>
            @endif
            @error('s3')
                <x-alert variant="danger" class="mb-4">{{ $message }}</x-alert>
            @enderror

            @if($this->managedByEnv())
                <p class="text-sm font-semibold text-content">{{ __('app.settings.services.backup.managed_by_env_title') }}</p>
                <p class="mt-1 text-sm text-content-muted">{{ __('app.settings.services.backup.managed_by_env_description') }}</p>
            @else
                <form wire:submit="save" class="space-y-4">
                    <label class="flex gap-2 text-sm text-content">
                        <input wire:model.live="enabled" type="checkbox" class="size-4 rounded border-border text-primary focus:ring-primary/20">
                        {{ __('app.settings.services.backup.enabled') }}
                    </label>

                    @if($enabled)
                        <div class="grid grid-cols-2 gap-4">
                            <x-select
                                :label="__('app.settings.services.backup.frequency')"
                                wire:model.live="frequency"
                                :options="[
                                    'daily' => __('app.settings.services.backup.frequency_daily'),
                                    'weekly' => __('app.settings.services.backup.frequency_weekly'),
                                    'monthly' => __('app.settings.services.backup.frequency_monthly'),
                                ]"
                            />
                            <x-settings.input wire:model="time" type="time" :label="__('app.settings.services.backup.time')"/>
                        </div>
                        @if($frequency === 'weekly')
                            <x-settings.input wire:model="day_of_week" type="number" :label="__('app.settings.services.backup.day_of_week')"/>
                        @elseif($frequency === 'monthly')
                            <x-settings.input wire:model="day_of_month" type="number" :label="__('app.settings.services.backup.day_of_month')"/>
                        @endif
                        <div class="border-t border-border pt-4">
                            <p class="text-xs font-bold uppercase text-content-muted">{{ __('app.settings.services.backup.s3_section') }}</p>
                            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                                <x-settings.input wire:model="aws_access_key_id" :label="__('app.settings.services.backup.aws_access_key_id').' *'"/>
                                <x-settings.input wire:model="aws_secret_access_key" type="password" :label="__('app.settings.services.backup.aws_secret_access_key')" :placeholder="__('app.settings.services.backup.aws_secret_keep')"/>
                                <x-settings.input wire:model="aws_default_region" :label="__('app.settings.services.backup.aws_default_region').' *'"/>
                                <x-settings.input wire:model="aws_bucket" :label="__('app.settings.services.backup.aws_bucket').' *'"/>
                            </div>
                            <x-settings.input wire:model="aws_endpoint" class="mt-4" :label="__('app.settings.services.backup.aws_endpoint')"/>
                            <label class="mt-4 flex gap-2 text-sm text-content">
                                <input wire:model="aws_use_path_style_endpoint" type="checkbox" class="size-4 rounded border-border text-primary focus:ring-primary/20">
                                {{ __('app.settings.services.backup.aws_use_path_style_endpoint') }}
                            </label>
                            <x-button :label="__('app.settings.services.backup.test_connection')" wire:click="testConnection" variant="secondary" size="cta" class="mt-4" spinner="testConnection" />
                        </div>
                    @endif

                    @if(app(EnvironmentCapabilities::class)->can('manage-backup-settings'))
                        <x-button type="submit" :label="__('app.settings.services.backup.save')" size="cta" spinner="save" />
                    @endif
                </form>
            @endif
        </x-settings.panel>
    @endunless

    @if($this->managedByEnv())
        <x-settings.panel flush>
            <div class="border-b border-border-light p-5">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h2 class="text-base font-bold text-content">{{ __('app.settings.services.backup.archives_title') }}</h2>
                        <p class="mt-1 text-sm text-content-muted">{{ __('app.settings.services.backup.archives_description') }}</p>
                    </div>
                    @allowed('manage-backup-settings')
                        <div class="shrink-0">
                            <x-app-link
                                class="text-sm font-semibold text-primary hover:text-primary-hover"
                                :href="route('settings.services.backups.files.download')"
                                download
                            >
                                {{ __('app.settings.services.backup.archives_download_files') }}
                            </x-app-link>
                            <p class="mt-1 max-w-xs text-xs text-content-muted">{{ __('app.settings.services.backup.archives_download_files_hint') }}</p>
                        </div>
                    @endallowed
                </div>
            </div>

            @if($archivesError)
                <div class="p-5">
                    <x-alert variant="danger">{{ $archivesError }}</x-alert>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead class="border-b border-border bg-surface-muted text-content-muted">
                            <tr>
                                <th class="px-4 py-3 text-xs font-medium">{{ __('app.settings.services.backup.archives_date') }}</th>
                                <th class="px-4 py-3 text-xs font-medium">{{ __('app.settings.services.backup.archives_filename') }}</th>
                                <th class="px-4 py-3 text-xs font-medium">{{ __('app.settings.services.backup.archives_size') }}</th>
                                <th class="px-4 py-3 text-xs font-medium"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @forelse ($archives as $archive)
                                <tr wire:key="backup-{{ $archive['filename'] }}">
                                    <td class="px-4 py-3 text-content">
                                        {{ $archive['date_label'] }}
                                    </td>
                                    <td class="px-4 py-3 font-mono text-xs text-content-muted">
                                        {{ $archive['filename'] }}
                                    </td>
                                    <td class="px-4 py-3 text-content-muted">
                                        {{ \Illuminate\Support\Number::fileSize($archive['size_bytes']) }}
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        @allowed('manage-backup-settings')
                                            <x-app-link
                                                class="text-sm font-semibold text-primary hover:text-primary-hover"
                                                :href="route('settings.services.backups.download', ['filename' => $archive['filename']])"
                                                download
                                            >
                                                {{ __('app.settings.services.backup.archives_download') }}
                                            </x-app-link>
                                        @endallowed
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-8 text-center text-sm text-content-muted">
                                        {{ __('app.settings.services.backup.archives_empty') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
        </x-settings.panel>
    @endif
</section>
