<?php
namespace App\Livewire\Pages;

use App\Models\Appointment;
use App\Models\Invoice;
use App\Models\LabRequest;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\PatientAttachment;
use App\Models\Prescription;
use App\Models\Vital;
use App\Services\AuditService;
use App\Services\PatientService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Unified patient file (EMR): demographics, alerts, visits, prescriptions, labs, attachments, invoices. */
class PatientProfilePage extends Component
{
    use WithFileUploads;

    public int $patientId;
    public string $tab = 'overview';
    public string $attTitle = '';
    public $attFile = null;

    public function mount(Patient $patient, AuditService $audit): void
    {
        Gate::authorize('view', $patient);
        $this->patientId = $patient->id;
        $audit->logView($patient);
    }

    #[On('patient-saved')]
    public function refreshPatient(): void
    {
        unset($this->patient);
    }

    #[Computed]
    public function patient(): Patient
    {
        $p = Patient::query()->with('insuranceCompany')->findOrFail($this->patientId);
        Gate::authorize('view', $p);           // re-authorised on every round-trip

        return $p;
    }

    #[Computed]
    public function clinical(): bool
    {
        return auth()->user()->can('viewClinical', $this->patient);
    }

    public function setTab(string $tab): void
    {
        $tabs = ['overview', 'visits'];
        if ($this->clinical) {
            array_push($tabs, 'prescriptions', 'labs', 'attachments');
        }
        if (auth()->user()->can('billing.view')) {
            $tabs[] = 'invoices';
        }
        $this->tab = in_array($tab, $tabs, true) ? $tab : 'overview';
    }

    #[Computed]
    public function stats(): array
    {
        $row = Appointment::query()->where('patient_id', $this->patientId)
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as done, MAX(CASE WHEN status = 'completed' THEN appointment_date END) as last")->first();

        return ['total' => (int) $row->total, 'done' => (int) $row->done, 'last' => $row->last ? substr((string) $row->last, 0, 10) : null,
            'balance' => (float) Invoice::query()->where('patient_id', $this->patientId)->where('status', '!=', 'void')->selectRaw('SUM(total - paid) as b')->value('b')];
    }

    #[Computed]
    public function vitals()
    {
        return $this->clinical ? Vital::query()->where('patient_id', $this->patientId)->latest()->limit(8)->get() : collect();
    }

    #[Computed]
    public function visits()
    {
        $visits = Appointment::query()->with(['doctor.user', 'clinic'])->where('patient_id', $this->patientId)->latest('appointment_date')->limit(30)->get();
        if ($this->clinical) {
            $records = MedicalRecord::query()->whereIn('appointment_id', $visits->pluck('id'))->get()->groupBy('appointment_id');   // O(1) lookup map
            $visits->each(fn ($v) => $v->setRelation('records', $records->get($v->id, collect())));
        }

        return $visits;
    }

    #[Computed]
    public function prescriptions()
    {
        return Prescription::query()->with(['doctor.user', 'items.medicine'])->where('patient_id', $this->patientId)->latest()->limit(30)->get();
    }

    #[Computed]
    public function labs()
    {
        return LabRequest::query()->with('doctor.user')->where('patient_id', $this->patientId)->latest()->limit(30)->get();
    }

    #[Computed]
    public function attachments()
    {
        return PatientAttachment::query()->with('uploader:id,name')->where('patient_id', $this->patientId)->latest()->get();
    }

    #[Computed]
    public function invoices()
    {
        return Invoice::query()->where('patient_id', $this->patientId)->latest()->limit(30)->get();
    }

    public function upload(PatientService $svc): void
    {
        Gate::authorize('attach', $this->patient);
        $this->validate([
            'attTitle' => ['required', 'string', 'max:150'],
            'attFile' => ['required', 'file', 'mimes:'.implode(',', config('clinic.lab.mimes')), 'max:'.config('clinic.lab.max_kb')],
        ], [], ['attTitle' => __('clinic.ui.title'), 'attFile' => __('clinic.ui.attachment')]);
        $svc->attach($this->patient, $this->attTitle, $this->attFile, auth()->user());
        $this->reset('attTitle', 'attFile');
        unset($this->attachments);
        $this->dispatch('toast', message: __('clinic.toast.uploaded'));
    }

    public function removeAttachment(int $id, PatientService $svc): void
    {
        Gate::authorize('attach', $this->patient);
        $svc->detach(PatientAttachment::query()->where('patient_id', $this->patientId)->findOrFail($id));
        unset($this->attachments);
        $this->dispatch('toast', message: __('clinic.toast.deleted'));
    }

    public function render()
    {
        return view('pages.patient-profile')->title($this->patient->name);
    }
}
