<?php
namespace App\Jobs;

use App\Services\ReportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Storage;

/** Builds a report CSV in the background (large date ranges never block a web request). */
class GenerateReportExport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 2;
    public int $timeout = 300;

    public function __construct(
        public int $userId,
        public string $type,
        public ?int $branchId,
        public string $from,
        public string $to,
        public string $locale = 'ar',
    ) {}

    public static function directoryFor(int $userId): string
    {
        return 'exports/'.$userId;
    }

    public function handle(ReportService $reports): void
    {
        app()->setLocale($this->locale);
        $data = $reports->run($this->type, $this->branchId, $this->from, $this->to);

        $fh = fopen('php://temp', 'w+');
        fwrite($fh, "\xEF\xBB\xBF");      // UTF-8 BOM so Excel renders Arabic correctly
        fputcsv($fh, array_map(fn ($c) => __('clinic.report_cols.'.$c), $data['columns']));
        foreach ($data['rows'] as $row) {
            fputcsv($fh, array_map(fn ($c) => $this->safe($row[$c] ?? ''), $data['columns']));
        }
        rewind($fh);

        $name = sprintf('%s_%s_%s_%s.csv', $this->type, $this->from, $this->to, now()->format('His'));
        Storage::disk(config('clinic.lab.disk'))->put(self::directoryFor($this->userId).'/'.$name, stream_get_contents($fh));
        fclose($fh);
    }

    /** CSV/formula-injection guard: cells starting with = + - @ are prefixed with a quote. */
    private function safe(mixed $v): string
    {
        $v = (string) $v;

        return preg_match('/^[=+\-@]/', $v) && ! is_numeric($v) ? "'".$v : $v;
    }
}

/*
SYSTEM DESIGN:
Queued export job (database/redis queue in production, sync in tests). Output stored on the private disk under exports/{user_id}.

DATA STRUCTURE:
Streamed CSV in php://temp (constant memory per row).
*/
