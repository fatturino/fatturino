<?php

namespace App\Services;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

class BackupFilesExportService
{
    /**
     * Build a temporary ZIP of the current documents and logos disks.
     *
     * Caller must delete the returned path after streaming.
     *
     * @throws RuntimeException
     */
    public function buildZip(): string
    {
        $tempBase = tempnam(sys_get_temp_dir(), 'fatturino-files-');
        if ($tempBase === false) {
            throw new RuntimeException('Unable to allocate temporary files export path.');
        }

        $zipPath = $tempBase.'.zip';
        @unlink($tempBase);

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Unable to create files export archive.');
        }

        $entryTemps = [];
        $committed = false;

        try {
            $this->addDiskFiles($zip, Storage::disk('documents'), 'documents/', $entryTemps);
            $this->addDiskFiles($zip, Storage::disk('logos'), 'logos/', $entryTemps);

            if ($zip->close() !== true) {
                throw new RuntimeException('Unable to finalize files export archive.');
            }

            $committed = true;
        } finally {
            if (! $committed) {
                @$zip->close();
            }

            foreach ($entryTemps as $entryTemp) {
                @unlink($entryTemp);
            }

            if (! $committed) {
                @unlink($zipPath);
            }
        }

        return $zipPath;
    }

    public function isManagedByEnv(): bool
    {
        return (bool) config('backup.managed_by_env');
    }

    /**
     * @param  list<string>  $entryTemps
     */
    private function addDiskFiles(ZipArchive $zip, Filesystem $disk, string $prefix, array &$entryTemps): void
    {
        foreach ($disk->allFiles() as $path) {
            $relative = ltrim(str_replace('\\', '/', $path), '/');
            if ($relative === '' || str_contains($relative, '..')) {
                continue;
            }

            $stream = $disk->readStream($path);
            if ($stream === false || ! is_resource($stream)) {
                throw new RuntimeException('Unable to read files export entry: '.$relative);
            }

            $entryTemp = tempnam(sys_get_temp_dir(), 'fatturino-entry-');
            if ($entryTemp === false) {
                fclose($stream);
                throw new RuntimeException('Unable to allocate temporary files export entry.');
            }

            $out = fopen($entryTemp, 'wb');
            if ($out === false) {
                fclose($stream);
                @unlink($entryTemp);
                throw new RuntimeException('Unable to write temporary files export entry.');
            }

            try {
                stream_copy_to_stream($stream, $out);
            } finally {
                fclose($out);
                fclose($stream);
            }

            if ($zip->addFile($entryTemp, $prefix.$relative) !== true) {
                @unlink($entryTemp);
                throw new RuntimeException('Unable to add files export entry: '.$relative);
            }

            $entryTemps[] = $entryTemp;
        }
    }
}
