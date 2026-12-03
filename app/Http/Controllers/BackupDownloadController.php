<?php

namespace App\Http\Controllers;

use App\Services\BackupArchiveService;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class BackupDownloadController extends Controller
{
    public function __invoke(string $filename, BackupArchiveService $backups): StreamedResponse
    {
        abort_unless($backups->isManagedByEnv(), 404);

        try {
            $stream = $backups->stream($filename);
        } catch (InvalidArgumentException|NotFoundHttpException) {
            throw new NotFoundHttpException;
        } catch (Throwable $exception) {
            Log::warning('Backup download failed.', [
                'filename' => $filename,
                'exception' => $exception,
            ]);

            throw new NotFoundHttpException;
        }

        return response()->streamDownload(function () use ($stream): void {
            try {
                fpassthru($stream);
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
        }, $filename, [
            'Content-Type' => 'application/zip',
        ]);
    }
}
