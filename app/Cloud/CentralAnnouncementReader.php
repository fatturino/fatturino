<?php

declare(strict_types=1);

namespace App\Cloud;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Reads global announcements from the Cloud central database.
 * Fail-soft: connection/schema errors yield an empty list.
 *
 * Cache must use Cache::store() (not Cache::remember on the facade root).
 * Under Stancl, the cache manager forces tags; database/file stores do not
 * support tags and would throw on every request, hiding all announcements.
 */
final class CentralAnnouncementReader
{
    public const CACHE_KEY = 'cloud.central_announcements.active';

    public const CACHE_TTL_SECONDS = 60;

    /**
     * @return list<array{
     *     id: int|string,
     *     title: string|null,
     *     body: string,
     *     level: string,
     *     link_url: string|null,
     *     link_label: string|null
     * }>
     */
    public function active(): array
    {
        try {
            // Bypass Stancl TenantCacheManager::__call tagging.
            return Cache::store((string) config('cache.default'))->remember(
                self::CACHE_KEY,
                self::CACHE_TTL_SECONDS,
                fn (): array => $this->queryActive(),
            );
        } catch (Throwable $exception) {
            Log::warning('cloud.announcements.read_failed', [
                'message' => $exception->getMessage(),
            ]);

            return [];
        }
    }

    /**
     * @return list<array{
     *     id: int|string,
     *     title: string|null,
     *     body: string,
     *     level: string,
     *     link_url: string|null,
     *     link_label: string|null
     * }>
     */
    private function queryActive(): array
    {
        $connection = (string) config('tenancy.database.central_connection', 'central');
        $driver = config("database.connections.{$connection}.driver");

        if (! is_string($driver) || $driver === '') {
            return [];
        }

        if (! Schema::connection($connection)->hasTable('announcements')) {
            return [];
        }

        $now = now()->toDateTimeString();

        return DB::connection($connection)
            ->table('announcements')
            ->where('is_active', true)
            ->where(function ($query) use ($now): void {
                $query->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function ($query) use ($now): void {
                $query->whereNull('ends_at')->orWhere('ends_at', '>', $now);
            })
            ->orderByDesc('updated_at')
            ->get(['id', 'title', 'body', 'level', 'link_url', 'link_label'])
            ->map(static fn (object $row): array => [
                'id' => $row->id,
                'title' => is_string($row->title) && $row->title !== '' ? $row->title : null,
                'body' => (string) $row->body,
                'level' => (string) $row->level,
                'link_url' => is_string($row->link_url) && $row->link_url !== '' ? $row->link_url : null,
                'link_label' => is_string($row->link_label) && $row->link_label !== '' ? $row->link_label : null,
            ])
            ->all();
    }
}
