<?php

namespace App\Http\Controllers;

use App\Domain\MosqueDatabase;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

final class BackupController
{
    public function __invoke(): BinaryFileResponse
    {
        abort_unless(DB::getDefaultConnection() === 'mosque', 403);
        $database = DB::connection('mosque');
        abort_unless($database->getDriverName() === 'sqlite', 501, 'Backup downloads are available for SQLite installations.');

        $snapshot = @tempnam(MosqueDatabase::directory(), 'accounting-backup-');
        abort_if($snapshot === false, 503, 'Could not prepare the backup. Please try again.');

        try {
            abort_unless($database->statement('VACUUM INTO ?', [$snapshot]), 503, 'Could not create the backup. Please try again.');
            clearstatcache(true, $snapshot);

            $download = new BinaryFileResponse($snapshot, headers: [
                'Content-Type' => 'application/vnd.sqlite3',
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ], public: false, autoLastModified: false);
            return $download->setContentDisposition('attachment', 'base-masjid-backup-'.now()->format('Y-m-d-His').'.sqlite')
                ->deleteFileAfterSend();
        } catch (Throwable $error) {
            @unlink($snapshot);
            throw $error;
        }
    }
}
