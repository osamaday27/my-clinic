<?php
namespace App\Livewire\Pages;

use App\Services\DashboardService;
use App\Support\CurrentBranch;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Computed;
use Livewire\Component;

class DashboardPage extends Component
{
    #[Computed]
    public function revenue(): array
    {
        $branch = CurrentBranch::id();

        return Cache::remember("dash:rev:{$branch}:".today()->toDateString(), 60, fn () => app(DashboardService::class)->revenueSeries($branch, 7));
    }

    #[Computed]
    public function kpis(): array
    {
        return app(DashboardService::class)->kpis(CurrentBranch::id(), today()->toDateString());
    }

    public function render()
    {
        return view('pages.dashboard')->title(__('clinic.nav.dashboard'));
    }
}
