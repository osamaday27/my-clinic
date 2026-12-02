<?php
namespace App\Livewire\Pages;

use App\Jobs\GenerateReportExport;
use App\Services\AuditService;
use App\Services\ReportService;
use App\Support\CurrentBranch;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

class ReportsPage extends Component
{
    #[Url]
    public string $type = 'revenue';
    #[Url]
    public string $from = '';
    #[Url]
    public string $to = '';

    public function mount(): void
    {
        $this->type = in_array($this->type, ReportService::TYPES, true) ? $this->type : 'revenue';
        $this->from = $this->validDate($this->from) ?? today()->startOfMonth()->toDateString();
        $this->to = $this->validDate($this->to) ?? today()->toDateString();
    }

    private function validDate(string $d): ?string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) ? $d : null;
    }

    public function setType(string $type): void
    {
        $this->type = in_array($type, ReportService::TYPES, true) ? $type : 'revenue';
    }

    public function preset(string $range): void
    {
        [$this->from, $this->to] = match ($range) {
            'today' => [today()->toDateString(), today()->toDateString()],
            'week' => [today()->subDays(6)->toDateString(), today()->toDateString()],
            'last_month' => [today()->subMonthNoOverflow()->startOfMonth()->toDateString(), today()->subMonthNoOverflow()->endOfMonth()->toDateString()],
            default => [today()->startOfMonth()->toDateString(), today()->toDateString()],
        };
    }

    #[Computed]
    public function report(): array
    {
        $this->validate(['from' => ['required', 'date_format:Y-m-d'], 'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from']], [],
            ['from' => __('clinic.ui.from'), 'to' => __('clinic.ui.to')]);

        return app(ReportService::class)->run($this->type, CurrentBranch::id(), $this->from, $this->to);
    }

    #[Computed]
    public function exports(): array
    {
        $disk = Storage::disk(config('clinic.lab.disk'));

        return collect($disk->files(GenerateReportExport::directoryFor(auth()->id())))
            ->sortByDesc(fn ($f) => $disk->lastModified($f))->take(6)
            ->map(fn ($f) => ['name' => basename($f), 'kb' => (int) ceil($disk->size($f) / 1024)])->values()->all();
    }

    public function export(AuditService $audit): void
    {
        $this->report;   // validates the range
        GenerateReportExport::dispatch(auth()->id(), $this->type, CurrentBranch::id(), $this->from, $this->to, app()->getLocale());
        $audit->log('report.exported', null, ['type' => $this->type, 'from' => $this->from, 'to' => $this->to]);
        unset($this->exports);
        $this->dispatch('toast', message: __('clinic.toast.export_queued'), type: 'info');
    }

    public function render()
    {
        return view('pages.reports')->title(__('clinic.nav.reports'));
    }
}
