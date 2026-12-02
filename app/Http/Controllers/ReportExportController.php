<?php
namespace App\Http\Controllers;

use App\Jobs\GenerateReportExport;
use App\Services\AuditService;
use Illuminate\Support\Facades\Storage;

class ReportExportController extends Controller
{
    /** Downloads a CSV produced by the GenerateReportExport job. Files live in a per-user private folder (no cross-user access). */
    public function __invoke(string $file, AuditService $audit)
    {
        $path = GenerateReportExport::directoryFor(auth()->id()).'/'.basename($file);
        $disk = Storage::disk(config('clinic.lab.disk'));
        abort_unless($disk->exists($path), 404);
        $audit->log('report.downloaded', null, ['file' => basename($file)]);

        return $disk->download($path, basename($file), ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
