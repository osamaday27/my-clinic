<?php
namespace App\Livewire;

use App\Enums\AppointmentStatus as S;
use App\Enums\Role;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Services\AppointmentService;
use App\Services\BillingService;
use App\Support\CurrentBranch;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

class AppointmentsBoard extends Component
{
    public string $date = '';
    public string $doctorFilter = '';
    public string $statusFilter = '';
    public bool $pickDate = false;
    public bool $compact = false;

    public ?int $rescheduleId = null;
    public string $newDate = '';
    public string $newTime = '';

    public function mount(bool $pickDate = false, bool $compact = false): void
    {
        $this->date = today()->toDateString();
        $this->pickDate = $pickDate;
        $this->compact = $compact;
    }

    /** Counts per status for the filter tabs (computed from the already-loaded day list: no extra query). */
    #[Computed]
    public function counts(): array
    {
        $all = $this->dayList;

        return [
            '' => $all->count(),
            'scheduled' => $all->whereIn('status', [S::Scheduled, S::Confirmed])->count(),
            'checked_in' => $all->where('status', S::CheckedIn)->count(),
            'in_progress' => $all->where('status', S::InProgress)->count(),
            'completed' => $all->where('status', S::Completed)->count(),
            'cancelled' => $all->whereIn('status', [S::Cancelled, S::NoShow])->count(),
        ];
    }

    /** Whole day for this user (doctor-scoped), before the status filter. */
    #[Computed]
    public function dayList()
    {
        $filters = ['doctor_id' => $this->doctorFilter ?: null];
        $user = auth()->user();
        if ($user->role === Role::Doctor) {
            $filters['doctor_id'] = $user->doctorId() ?? 0;
        }

        return app(AppointmentService::class)->board(CurrentBranch::id(), $this->date, $filters);
    }

    public function setStatus(string $status): void
    {
        $this->statusFilter = in_array($status, ['', 'scheduled', 'checked_in', 'in_progress', 'completed', 'cancelled'], true) ? $status : '';
    }

    #[On('appointment-saved')]
    public function refresh(): void
    {
        // re-render only
    }

    #[Computed]
    public function appointments()
    {
        $all = $this->dayList;      // a doctor can never widen the doctor filter (see dayList)

        return match ($this->statusFilter) {
            'scheduled' => $all->whereIn('status', [S::Scheduled, S::Confirmed])->values(),
            'cancelled' => $all->whereIn('status', [S::Cancelled, S::NoShow])->values(),
            '' => $all,
            default => $all->where('status', S::tryFrom($this->statusFilter))->values(),
        };
    }

    #[Computed]
    public function doctors()
    {
        return app(\App\Services\CatalogService::class)->doctorsFor(CurrentBranch::id());
    }

    /** Patient currently in consultation, otherwise the next one in the waiting room. */
    #[Computed]
    public function active(): ?Appointment
    {
        $all = $this->dayList;

        return $all->firstWhere('status', S::InProgress)
            ?? $all->where('status', S::CheckedIn)->sortBy('token_number')->first();
    }

    #[Computed]
    public function queue()
    {
        $activeId = $this->active?->id;

        return $this->dayList->where('status', S::CheckedIn)->where('id', '!=', $activeId)->sortBy('token_number')->values();
    }

    #[Computed]
    public function lastVisit(): ?string
    {
        if (! $this->active) {
            return null;
        }

        return Appointment::query()->where('patient_id', $this->active->patient_id)
            ->where('status', S::Completed->value)->where('id', '!=', $this->active->id)
            ->max('appointment_date');
    }

    private function find(int $id): Appointment
    {
        // Branch-scoped lookup: a tampered $id from another branch yields 404.
        return Appointment::query()->forBranch(CurrentBranch::id())->findOrFail($id);
    }

    public function checkIn(int $id, AppointmentService $svc): void
    {
        $a = $this->find($id);
        Gate::authorize('manage', $a);
        $svc->transition($a, S::CheckedIn);
        $this->toast(__('clinic.toast.checked_in'));
    }

    public function start(int $id, AppointmentService $svc): void
    {
        $a = $this->find($id);
        Gate::authorize('treat', $a);
        $svc->transition($a, S::InProgress);
        if (auth()->user()->can('consultation.access')) {
            $this->redirectRoute('consultation', ['appointment' => $a->id]);
        }
    }

    public function complete(int $id, BillingService $billing): void
    {
        $a = $this->find($id);
        Gate::authorize('treat', $a);
        $invoice = $billing->completeVisit($a);
        $this->toast(__('clinic.toast.completed', ['no' => $invoice->number]));
    }

    public function cancel(int $id, AppointmentService $svc): void
    {
        $a = $this->find($id);
        Gate::authorize('manage', $a);
        $svc->transition($a, S::Cancelled, 'front-desk');
        $this->toast(__('clinic.toast.cancelled'));
    }

    public function noShow(int $id, AppointmentService $svc): void
    {
        $a = $this->find($id);
        Gate::authorize('manage', $a);
        $svc->transition($a, S::NoShow);
        $this->toast(__('clinic.toast.no_show'));
    }

    public function openReschedule(int $id): void
    {
        $a = $this->find($id);
        Gate::authorize('manage', $a);
        $this->rescheduleId = $id;
        $this->newDate = $a->appointment_date->toDateString();
        $this->newTime = $a->time_label;
    }

    public function saveReschedule(AppointmentService $svc): void
    {
        $this->validate(
            ['newDate' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'], 'newTime' => ['required', 'date_format:H:i']],
            [], ['newDate' => __('clinic.attributes.appointment_date'), 'newTime' => __('clinic.attributes.start_time')],
        );
        $a = $this->find($this->rescheduleId);
        Gate::authorize('manage', $a);
        $svc->reschedule($a, $this->newDate, $this->newTime);
        $this->reset('rescheduleId', 'newDate', 'newTime');
        $this->toast(__('clinic.toast.rescheduled'));
    }

    private function toast(string $message, string $type = 'success'): void
    {
        unset($this->dayList, $this->appointments, $this->counts, $this->active, $this->queue);
        $this->dispatch('toast', message: $message, type: $type);
    }

    public function render()
    {
        return view('livewire.appointments-board');
    }
}

/*
SYSTEM DESIGN:
Split-view controller (table + right-hand 'Next patient' card). Every mutating action: find() is branch-scoped -> Gate::authorize() (policy) -> service (FSM + transaction). Polls every 15s so the live queue stays current without WebSockets.

DATA STRUCTURE:
Computed collections: appointments (eager-loaded, ordered by start_time) -> derived views active / queue via in-memory filter + sortBy(token). Queue = priority list ordered by token_number (FIFO).
*/
