<?php

namespace App\Http\Controllers;

use App\Services\BackupFilesExportService;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class BackupFilesDownloadController extends Controller
{
    public function __invoke(BackupFilesExportService $export): StreamedResponse
    {
        abort_unless($export->isManagedByEnv(), 404);

        try {
            $path = $export->buildZip();
        } catch (Throwable $exception) {
            Log::warning('Backup files export failed.', [
                'exception' => $exception,
            ]);

            throw new NotFoundHttpException;
        }

        $filename = 'documents-and-logos-'.now()->format('Y-m-d-H-i-s').'.zip';

        return response()->streamDownload(function () use ($path): void {
            $stream = null;

            try {
                $stream = fopen($path, 'rb');
                if ($stream === false) {
                    return;
                }

                fpassthru($stream);
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }

                @unlink($path);
            }
        }, $filename, [
            'Content-Type' => 'application/zip',
        ]);
    }
}
