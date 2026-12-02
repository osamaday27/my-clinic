<?php
namespace App\Livewire\Pages;

use App\Models\Patient;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class PatientsPage extends Component
{
    use WithPagination;

    public string $search = '';

    #[On('patient-saved')]
    public function refresh(): void
    {
        unset($this->patients);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function patients()
    {
        return Patient::query()->with('insuranceCompany')->visibleTo(auth()->user())->search($this->search)
            ->orderBy('name_ar')->simplePaginate(15);       // Rule 15: pagination, no ->get() of the whole table
    }

    /** Hub counters (cached 5 min; one aggregate query). */
    #[Computed]
    public function stats(): array
    {
        return \Illuminate\Support\Facades\Cache::remember('patients:stats', 300, function () {
            $row = Patient::query()->selectRaw('COUNT(*) as total, SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as fresh, SUM(CASE WHEN insurance_company_id IS NOT NULL THEN 1 ELSE 0 END) as insured',
                [now()->startOfMonth()])->first();

            return ['total' => (int) $row->total, 'fresh' => (int) $row->fresh, 'insured' => (int) $row->insured];
        });
    }

    public function render()
    {
        return view('pages.patients')->title(__('clinic.nav.patients'));
    }
}

/*
SYSTEM DESIGN:
Patient directory with server-side pagination and the same visibleTo() scope as global search.

DATA STRUCTURE:
simplePaginate(15): LIMIT/OFFSET without COUNT(*) -> cheaper on large tables.
*/
