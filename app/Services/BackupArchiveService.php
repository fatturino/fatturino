<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;
use Spatie\Backup\BackupDestination\Backup;
use Spatie\Backup\BackupDestination\BackupDestination;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class BackupArchiveService
{
    /**
     * @return Collection<int, array{filename: string, date_label: string, size_bytes: int}>
     */
    public function list(): Collection
    {
        $destination = $this->destination();

        if (! $destination->isReachable()) {
            throw new RuntimeException(
                $destination->connectionError()?->getMessage() ?: 'Unable to reach backup storage.'
            );
        }

        return $destination->backups()
            ->map(fn (Backup $backup): array => [
                'filename' => basename($backup->path()),
                'date_label' => $backup->date()->timezone(config('app.timezone'))->format('d/m/Y H:i'),
                'size_bytes' => (int) $backup->sizeInBytes(),
            ])
            ->values();
    }

    /**
     * Resolve a client-supplied basename to a full S3 key under the tenant backup prefix.
     *
     * @throws InvalidArgumentException
     */
    public function resolvePath(string $filename): string
    {
        if (
            $filename === ''
            || str_contains($filename, '/')
            || str_contains($filename, '\\')
            || str_contains($filename, '..')
            || ! preg_match('/^[\w.\-]+\.zip$/i', $filename)
        ) {
            throw new InvalidArgumentException('Invalid backup filename.');
        }

        $prefix = trim((string) config('backup.backup.name'), '/');

        return $prefix === '' ? $filename : $prefix.'/'.$filename;
    }

    /**
     * @return resource
     */
    public function stream(string $filename)
    {
        $path = $this->resolvePath($filename);
        $disk = Storage::disk('s3');

        if (! $disk->exists($path)) {
            throw new NotFoundHttpException;
        }

        $stream = $disk->readStream($path);

        if ($stream === false || ! is_resource($stream)) {
            throw new RuntimeException('Unable to open backup stream.');
        }

        return $stream;
    }

    public function isManagedByEnv(): bool
    {
        return (bool) config('backup.managed_by_env');
    }

    private function destination(): BackupDestination
    {
        return BackupDestination::create('s3', (string) config('backup.backup.name'));
    }
}
