<?php
namespace App\Livewire\Pages;

use App\Enums\AppointmentStatus as S;
use App\Enums\Role;
use App\Http\Requests\ConsultationNoteRequest;
use App\Http\Requests\IssuePrescriptionRequest;
use App\Models\Appointment;
use App\Models\LabRequest;
use App\Models\MedicalRecord;
use App\Models\Prescription;
use App\Models\Vital;
use App\Services\AppointmentService;
use App\Services\AuditService;
use App\Services\BillingService;
use App\Services\CatalogService;
use App\Services\ClinicalService;
use App\Services\PrescriptionService;
use App\Support\CurrentBranch;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;

/** Split-screen doctor workspace: patient summary + vitals on the side; note, e-prescription and orders in the main column. */
class ConsultationPage extends Component
{
    public ?int $appointmentId = null;

    public array $note = ['complaint' => '', 'examination' => '', 'diagnosis' => '', 'icd_code' => '', 'notes' => ''];

    public array $items = [];
    public string $rxNotes = '';
    public string $language = 'ar';
    public bool $acknowledged = false;
    public string $medSearch = '';

    public string $labType = 'lab';
    public string $testName = '';

    public function mount(AuditService $audit, ?int $appointment = null): void
    {
        if ($appointment) {
            $a = $this->load($appointment);
            $this->appointmentId = $a->id;
            $this->note['complaint'] = (string) $a->chief_complaint;
            $this->language = app()->getLocale();
            $audit->logView($a->patient);
        }
        $this->items = [];
    }

    private function load(int $id): Appointment
    {
        $a = Appointment::query()->forBranch(CurrentBranch::id())->with(['patient.insuranceCompany', 'doctor.user', 'clinic'])->findOrFail($id);
        Gate::authorize('treat', $a);     // treating doctor (or manager / super admin) only - IDOR guard

        return $a;
    }

    #[Computed]
    public function appointment(): ?Appointment
    {
        return $this->appointmentId ? $this->load($this->appointmentId) : null;
    }

    /** Today's queue for the doctor (or the whole branch for managers). */
    #[Computed]
    public function queue()
    {
        $u = auth()->user();

        return Appointment::query()->with(['patient', 'doctor.user'])
            ->forBranch(CurrentBranch::id())->onDate(today()->toDateString())
            ->whereIn('status', [S::CheckedIn->value, S::InProgress->value, S::Scheduled->value, S::Confirmed->value])
            ->when($u->role === Role::Doctor, fn ($q) => $q->where('doctor_id', $u->doctorId() ?? 0))
            ->orderByRaw("CASE status WHEN 'in_progress' THEN 0 WHEN 'checked_in' THEN 1 ELSE 2 END")
            ->orderBy('token_number')->get();
    }

    #[Computed]
    public function vitals()
    {
        return Vital::query()->where('patient_id', $this->appointment->patient_id)->latest()->limit(3)->get();
    }

    /** Last two completed visits with their diagnoses (2 queries, no N+1). */
    #[Computed]
    public function history()
    {
        return Appointment::query()->with(['doctor.user'])
            ->where('patient_id', $this->appointment->patient_id)->where('id', '!=', $this->appointmentId)
            ->where('status', S::Completed->value)->latest('appointment_date')->limit(2)->get()
            ->each(fn ($v) => $v->setRelation('records', MedicalRecord::query()->where('appointment_id', $v->id)->get()));
    }

    #[Computed]
    public function records()
    {
        return MedicalRecord::query()->where('appointment_id', $this->appointmentId)->latest()->get();
    }

    #[Computed]
    public function prescriptions()
    {
        return Prescription::query()->with('items.medicine')->where('appointment_id', $this->appointmentId)->latest()->get();
    }

    #[Computed]
    public function labs()
    {
        return LabRequest::query()->where('appointment_id', $this->appointmentId)->latest()->get();
    }

    /** Autocomplete over the cached drug catalogue (trade name, Arabic name or active ingredient). */
    #[Computed]
    public function medResults()
    {
        $q = mb_strtolower(trim($this->medSearch));
        if (mb_strlen($q) < 2) {
            return collect();
        }

        return app(PrescriptionService::class)->catalogue()
            ->filter(fn ($m) => str_contains(mb_strtolower($m->name_en.' '.$m->name_ar.' '.$m->generic_name), $q))
            ->take(8)->values();
    }

    #[Computed]
    public function testSuggestions()
    {
        return app(CatalogService::class)->services()->whereIn('category', ['lab', 'radiology'])->values();
    }

    #[Computed]
    public function conflicts()
    {
        $ids = array_filter(array_map('intval', array_column($this->items, 'medicine_id')));

        return $ids ? app(PrescriptionService::class)->allergyConflicts($this->appointment->patient, $ids) : collect();
    }

    public function start(AppointmentService $svc): void
    {
        $svc->transition($this->appointment, S::InProgress);
        unset($this->appointment);
        $this->dispatch('toast', message: __('clinic.toast.visit_started'));
    }

    public function saveNote(ClinicalService $svc): void
    {
        $this->validate(ConsultationNoteRequest::rulesFor('note'), [], ConsultationNoteRequest::attributesFor('note'));
        $svc->diagnose($this->appointment, $this->note);
        $this->note = ['complaint' => $this->note['complaint'], 'examination' => '', 'diagnosis' => '', 'icd_code' => '', 'notes' => ''];
        unset($this->records);
        $this->dispatch('toast', message: __('clinic.toast.diagnosis_saved'));
    }

    public function addMedicine(int $id): void
    {
        $m = app(PrescriptionService::class)->catalogue()->get($id);
        if (! $m || count($this->items) >= 15) {
            return;
        }
        $this->items[] = [
            'medicine_id' => $m->id, 'name' => trim($m->name.' '.$m->strength),
            'dose' => (string) ($m->default_dose ?? ''), 'frequency' => (string) ($m->default_frequency ?? ''),
            'duration_days' => $m->default_days ?: 5, 'instructions' => '',
        ];
        $this->medSearch = '';
        unset($this->conflicts);
    }

    public function removeItem(int $i): void
    {
        unset($this->items[$i]);
        $this->items = array_values($this->items);
        unset($this->conflicts);
    }

    public function issue(PrescriptionService $svc): void
    {
        $rules = IssuePrescriptionRequest::rulesFor();
        $rules['rxNotes'] = $rules['notes'];         // component property name differs from the request field
        unset($rules['notes']);
        $this->validate($rules, [], IssuePrescriptionRequest::attributesFor());
        $a = $this->appointment;
        $lines = array_map(fn ($i) => array_intersect_key($i, array_flip(['medicine_id', 'dose', 'frequency', 'duration_days', 'instructions'])), $this->items);
        $svc->issue($a->doctor, $a->patient, $lines, $a->id, $this->language, $this->rxNotes ?: null, $this->acknowledged);
        $this->reset('items', 'rxNotes', 'acknowledged');
        unset($this->prescriptions);
        $this->dispatch('toast', message: __('clinic.toast.rx_issued'));
    }

    public function requestLab(ClinicalService $svc): void
    {
        $this->validate(['labType' => ['required', 'in:lab,radiology'], 'testName' => ['required', 'string', 'max:150']], [],
            ['labType' => __('clinic.ui.type'), 'testName' => __('clinic.ui.test_name')]);
        $svc->requestLab($this->appointment, $this->labType, $this->testName);
        $this->reset('testName');
        unset($this->labs);
        $this->dispatch('toast', message: __('clinic.toast.lab_requested'));
    }

    public function finish(BillingService $billing)
    {
        $invoice = $billing->completeVisit($this->appointment);
        session()->flash('toast', __('clinic.toast.completed', ['no' => $invoice->number]));

        return $this->redirectRoute('consultation');
    }

    public function render()
    {
        return view('pages.consultation')->title(__('clinic.nav.consultation'));
    }
}

/*
SYSTEM DESIGN:
Doctor workspace. Every action re-authorises via load() -> Policy 'treat' (appointmentId is client-controlled). Business rules live in
ClinicalService / PrescriptionService / BillingService; validation in Form Requests shared with other components.

DATA STRUCTURE:
Drug autocomplete filters the cached id-keyed catalogue in memory (no query per keystroke).
*/
