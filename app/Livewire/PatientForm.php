<?php
namespace App\Livewire;

use App\Models\InsuranceCompany;
use App\Models\Patient;
use App\Services\PatientService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

class PatientForm extends Component
{
    public bool $open = false;
    public ?int $patientId = null;

    public string $name_ar = '';
    public string $name_en = '';
    public string $phone = '';
    public string $national_id = '';
    public string $birth_date = '';
    public string $gender = '';
    public string $allergies = '';
    public string $chronic_conditions = '';
    public string $insurance_company_id = '';
    public string $insurance_number = '';
    public string $blood_type = '';

    #[On('open-patient-form')]
    public function show(?int $id = null): void
    {
        $this->reset();
        if ($id) {
            $p = Patient::query()->findOrFail($id);
            Gate::authorize('update', $p);
            $this->patientId = $id;
            $this->fill([
                'name_ar' => (string) $p->name_ar, 'name_en' => (string) $p->name_en, 'phone' => (string) $p->phone,
                'national_id' => (string) $p->national_id, 'birth_date' => (string) $p->birth_date?->toDateString(), 'gender' => (string) $p->gender,
                'allergies' => (string) $p->allergies, 'chronic_conditions' => (string) $p->chronic_conditions,
                'insurance_company_id' => (string) $p->insurance_company_id, 'insurance_number' => (string) $p->insurance_number,
                'blood_type' => (string) $p->blood_type,
            ]);
        } else {
            Gate::authorize('create', Patient::class);
        }
        $this->open = true;
    }

    public function close(): void
    {
        $this->open = false;
    }

    #[Computed]
    public function companies()
    {
        return app(\App\Services\CatalogService::class)->insurers();
    }

    #[Computed]
    public function duplicatePhone(): bool
    {
        return strlen($this->phone) >= 7 && app(PatientService::class)->phoneExists($this->phone, $this->patientId);
    }

    public function save(PatientService $svc): void
    {
        $data = $this->validate(\App\Http\Requests\SavePatientRequest::rulesFor(), [], \App\Http\Requests\SavePatientRequest::attributesFor());

        if ($this->patientId) {
            $p = Patient::query()->findOrFail($this->patientId);
            Gate::authorize('update', $p);
            $svc->update($p, $data);
        } else {
            Gate::authorize('create', Patient::class);
            $p = $svc->register($data);
        }

        $this->open = false;
        $this->dispatch('patient-saved');
        $this->dispatch('toast', message: __('clinic.toast.patient_saved'));
        $this->dispatch('open-patient', id: $p->id);
    }

    public function render()
    {
        return view('livewire.patient-form');
    }
}

/*
SYSTEM DESIGN:
Patient registration/edit modal. Authorization is re-checked on save (never trust the client-side patientId). Duplicate phone is a soft warning (families legitimately share numbers), not a hard block.

DATA STRUCTURE:
Typed string properties (form state) -> validated array -> PatientService whitelist.
*/
