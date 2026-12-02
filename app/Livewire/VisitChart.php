<?php
namespace App\Livewire;

use App\Models\Appointment;
use App\Models\LabRequest;
use App\Models\MedicalRecord;
use App\Models\Vital;
use App\Services\ClinicalService;
use App\Support\CurrentBranch;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

class VisitChart extends Component
{
    public ?int $appointmentId = null;
    public string $tab = 'vitals';

    public array $v = ['bp_systolic' => '', 'bp_diastolic' => '', 'heart_rate' => '', 'temperature' => '', 'spo2' => '', 'weight' => '', 'height' => '', 'blood_sugar' => ''];
    public string $diagnosis = '';
    public string $icd_code = '';
    public string $notes = '';
    public string $lab_type = 'lab';
    public string $test_name = '';

    #[On('open-visit-chart')]
    public function show(int $appointmentId): void
    {
        $a = Appointment::query()->forBranch(CurrentBranch::id())->findOrFail($appointmentId);
        Gate::authorize('chart', $a);
        $this->reset();
        $this->appointmentId = $appointmentId;
        $this->tab = auth()->user()->can('treat', $a) ? 'diagnosis' : 'vitals';
    }

    public function close(): void
    {
        $this->reset();
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['vitals', 'diagnosis', 'lab'], true) ? $tab : 'vitals';
    }

    /** Re-authorised on EVERY round-trip (appointmentId is client-controlled). */
    #[Computed]
    public function appointment(): ?Appointment
    {
        if (! $this->appointmentId) {
            return null;
        }
        $a = Appointment::query()->forBranch(CurrentBranch::id())->with(['patient', 'doctor.user'])->findOrFail($this->appointmentId);
        Gate::authorize('chart', $a);

        return $a;
    }

    #[Computed]
    public function recentVitals()
    {
        return Vital::query()->where('patient_id', $this->appointment->patient_id)->latest()->limit(3)->get();
    }

    #[Computed]
    public function records()
    {
        return MedicalRecord::query()->where('appointment_id', $this->appointmentId)->latest()->get();
    }

    #[Computed]
    public function labs()
    {
        return LabRequest::query()->where('appointment_id', $this->appointmentId)->latest()->get();
    }

    public function saveVitals(ClinicalService $svc): void
    {
        $a = $this->appointment;
        $this->validate(\App\Http\Requests\RecordVitalsRequest::rulesFor('v'), [], \App\Http\Requests\RecordVitalsRequest::attributesFor('v'));

        $svc->recordVitals($a, $this->v, auth()->user());
        $this->reset('v');
        unset($this->recentVitals);
        $this->dispatch('toast', message: __('clinic.toast.vitals_saved'));
    }

    public function saveDiagnosis(ClinicalService $svc): void
    {
        $a = $this->appointment;
        Gate::authorize('treat', $a);
        $rules = \App\Http\Requests\ConsultationNoteRequest::rulesFor();
        $this->validate(['diagnosis' => $rules['diagnosis'], 'icd_code' => $rules['icd_code'], 'notes' => $rules['notes']], [], \App\Http\Requests\ConsultationNoteRequest::attributesFor());

        $svc->diagnose($a, ['diagnosis' => $this->diagnosis, 'icd_code' => $this->icd_code, 'notes' => $this->notes]);
        $this->reset('diagnosis', 'icd_code', 'notes');
        unset($this->records);
        $this->dispatch('toast', message: __('clinic.toast.diagnosis_saved'));
    }

    public function requestLab(ClinicalService $svc): void
    {
        $a = $this->appointment;
        Gate::authorize('treat', $a);
        $this->validate([
            'lab_type' => ['required', 'in:lab,radiology'],
            'test_name' => ['required', 'string', 'max:150'],
        ], [], ['lab_type' => __('clinic.ui.type'), 'test_name' => __('clinic.ui.test_name')]);

        $svc->requestLab($a, $this->lab_type, $this->test_name);
        $this->reset('test_name');
        unset($this->labs);
        $this->dispatch('toast', message: __('clinic.toast.lab_requested'));
    }

    public function render()
    {
        return view('livewire.visit-chart');
    }
}

/*
SYSTEM DESIGN:
Visit chart modal (EMR write side). Nurse: vitals. Doctor: vitals + diagnosis (ICD-10 validated) + lab/radiology orders. Authorization layers: branch-scoped lookup -> Policy 'chart' (every request) -> Policy 'treat' for clinical writes -> ClinicalService state guard.

DATA STRUCTURE:
Component state = flat typed props + one assoc array (v). Computed properties are invalidated with unset() after writes so lists refresh without extra queries.
*/
