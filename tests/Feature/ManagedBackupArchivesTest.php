<?php

use App\Contracts\EnvironmentCapabilities;
use App\Models\User;
use App\Services\DemoCapabilities;
use App\Services\UnrestrictedCapabilities;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    config()->set('backup.managed_by_env', true);
    config()->set('backup.backup.name', 'instance/backups');
    Storage::fake('s3');
    app()->instance(EnvironmentCapabilities::class, new UnrestrictedCapabilities);
});

it('lists managed S3 backups on the services page', function () {
    Storage::disk('s3')->put('instance/backups/2026-04-29-03-00-00.zip', 'zip-bytes');

    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test('pages::settings.services')
        ->assertOk()
        ->assertSee(__('app.settings.services.backup.archives_title'))
        ->assertSee('2026-04-29-03-00-00.zip')
        ->assertSee(__('app.settings.services.backup.archives_download'));
});

it('shows an empty state when no managed backups exist', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test('pages::settings.services')
        ->assertOk()
        ->assertSee(__('app.settings.services.backup.archives_empty'))
        ->assertDontSee(__('app.settings.services.backup.archives_download'));
});

it('downloads a managed backup zip as a stream', function () {
    Storage::disk('s3')->put('instance/backups/2026-04-29-03-00-00.zip', 'zip-bytes');

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('settings.services.backups.download', ['filename' => '2026-04-29-03-00-00.zip']))
        ->assertOk()
        ->assertHeader('content-type', 'application/zip')
        ->assertHeader('content-disposition', 'attachment; filename=2026-04-29-03-00-00.zip')
        ->assertStreamedContent('zip-bytes');
});

it('rejects path traversal and missing managed backups', function () {
    Storage::disk('s3')->put('other/backups/2026-04-29-03-00-00.zip', 'stolen');

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('settings.services.backups.download', ['filename' => '2026-04-29-03-00-00.zip']))
        ->assertNotFound();

    $this->actingAs($user)
        ->get('/services/backups/../other/backups/2026-04-29-03-00-00.zip/download')
        ->assertNotFound();
});

it('forbids managed backup download without capability', function () {
    Storage::disk('s3')->put('instance/backups/2026-04-29-03-00-00.zip', 'zip-bytes');
    app()->instance(EnvironmentCapabilities::class, new DemoCapabilities);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('settings.services.backups.download', ['filename' => '2026-04-29-03-00-00.zip']))
        ->assertForbidden();
});

it('does not expose backup download when backup is not managed by env', function () {
    config()->set('backup.managed_by_env', false);
    Storage::disk('s3')->put('instance/backups/2026-04-29-03-00-00.zip', 'zip-bytes');

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('settings.services.backups.download', ['filename' => '2026-04-29-03-00-00.zip']))
        ->assertNotFound();

    $this->actingAs($user);

    Livewire::test('pages::settings.services')
        ->assertOk()
        ->assertDontSee(__('app.settings.services.backup.archives_title'));
});
