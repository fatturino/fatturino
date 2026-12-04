<?php

use App\Cloud\CentralAnnouncementReader;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function (): void {
    Cache::store((string) config('cache.default'))->forget(CentralAnnouncementReader::CACHE_KEY);
});

function seedCentralAnnouncement(): void
{
    $central = DB::connection('central');
    $central->getPdo();

    Schema::connection('central')->create('announcements', function ($table): void {
        $table->id();
        $table->string('title')->nullable();
        $table->text('body');
        $table->string('level', 16)->default('info');
        $table->timestamp('starts_at')->nullable();
        $table->timestamp('ends_at')->nullable();
        $table->boolean('is_active')->default(true);
        $table->string('link_url')->nullable();
        $table->string('link_label')->nullable();
        $table->timestamps();
    });

    $central->table('announcements')->insert([
        'title' => 'Manutenzione programmata',
        'body' => 'Sabato dalle 02:00 alle 04:00 il servizio potrebbe non essere disponibile.',
        'level' => 'warning',
        'starts_at' => now()->subHour()->toDateTimeString(),
        'ends_at' => now()->addDay()->toDateTimeString(),
        'is_active' => true,
        'link_url' => 'https://status.example.test',
        'link_label' => 'Stato servizi',
        'created_at' => now()->toDateTimeString(),
        'updated_at' => now()->toDateTimeString(),
    ]);
}

it('shows no system notices when cloud is disabled', function (): void {
    config()->set('cloud.enabled', false);
    config()->set('cloud.billing.status', 'complimentary');
    config()->set('cloud.billing.access_until', now()->addDays(3)->toIso8601String());

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('Abbonamento in scadenza', false)
        ->assertDontSee(__('app.system_notices.region_label'), false);
});

it('shows a billing warning within 14 days for complimentary access', function (): void {
    config()->set('cloud.enabled', true);
    config()->set('cloud.billing.status', 'complimentary');
    config()->set('cloud.billing.access_until', now()->addDays(5)->toIso8601String());
    config()->set('cloud.billing_url', 'https://cloud.example.test/billing');

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Abbonamento in scadenza', false)
        ->assertSee('Gestisci abbonamento', false)
        ->assertSee('https://cloud.example.test/billing', false);
});

it('hides billing warning for active and comped entitlements', function (): void {
    config()->set('cloud.enabled', true);
    config()->set('cloud.billing.access_until', now()->addDays(3)->toIso8601String());
    config()->set('cloud.billing_url', 'https://cloud.example.test/billing');

    $user = User::factory()->create();

    foreach (['active', 'comped'] as $status) {
        config()->set('cloud.billing.status', $status);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Abbonamento in scadenza', false);
    }
});

it('hides billing warning when access_until is more than 14 days away', function (): void {
    config()->set('cloud.enabled', true);
    config()->set('cloud.billing.status', 'complimentary');
    config()->set('cloud.billing.access_until', now()->addDays(20)->toIso8601String());

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('Abbonamento in scadenza', false);
});

it('shows active central announcements on the authenticated shell', function (): void {
    config()->set('cloud.enabled', true);
    config()->set('cloud.billing.status', 'active');
    config()->set('cloud.billing.access_until', null);
    config()->set('database.connections.central', config('database.connections.sqlite'));
    config()->set('database.connections.central.database', ':memory:');
    config()->set('tenancy.database.central_connection', 'central');

    seedCentralAnnouncement();

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Manutenzione programmata', false)
        ->assertSee('Sabato dalle 02:00 alle 04:00', false)
        ->assertSee('Stato servizi', false)
        ->assertSee('https://status.example.test', false);
});

it('reads announcements through Cache::store to avoid stancl cache tags', function (): void {
    config()->set('cloud.enabled', true);
    config()->set('cache.default', 'array');
    config()->set('database.connections.central', config('database.connections.sqlite'));
    config()->set('database.connections.central.database', ':memory:');
    config()->set('tenancy.database.central_connection', 'central');

    seedCentralAnnouncement();

    // Production Cloud uses Stancl TenantCacheManager, which tags every Cache::* call.
    // Database/file stores reject tags; Cache::store()->remember() bypasses that path.
    $notices = app(CentralAnnouncementReader::class)->active();

    expect($notices)->not->toBeEmpty()
        ->and($notices[0]['title'])->toBe('Manutenzione programmata')
        ->and(Cache::store('array')->get(CentralAnnouncementReader::CACHE_KEY))->not->toBeNull();
});

it('still returns 402 when entitlement is expired', function (): void {
    config()->set('cloud.enabled', true);
    config()->set('cloud.billing.status', 'expired');
    config()->set('cloud.billing.access_until', now()->subDay()->toIso8601String());
    config()->set('cloud.billing_url', 'https://cloud.example.test/billing');

    User::factory()->create();

    $this->get(route('login'))
        ->assertStatus(402)
        ->assertSee('Gestisci abbonamento', false);
});
