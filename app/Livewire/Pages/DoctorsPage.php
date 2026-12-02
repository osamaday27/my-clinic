<?php
namespace App\Livewire\Pages;

use App\Http\Requests\SaveClinicRequest;
use App\Http\Requests\SaveDoctorRequest;
use App\Http\Requests\SaveServiceRequest;
use App\Http\Requests\SaveSpecialtyRequest;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\Service;
use App\Models\Specialty;
use App\Services\AuditService;
use App\Services\CatalogService;
use App\Support\CurrentBranch;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Module hub: clinics, specialties, doctors (schedule & fees) and the medical services catalogue. */
class DoctorsPage extends Component
{
    use WithPagination;

    #[Url]
    public string $tab = 'doctors';

    public ?string $editing = null;       // 'doctor' | 'service' | 'specialty' | 'clinic'
    public ?int $editId = null;
    public array $form = [];

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['doctors', 'services', 'specialties', 'clinics'], true) ? $tab : 'doctors';
        $this->cancel();
    }

    #[Computed]
    public function doctors()
    {
        return Doctor::query()->with(['user:id,name,phone', 'clinic', 'specialtyRef'])
            ->whereHas('clinic', fn ($q) => $q->where('branch_id', CurrentBranch::id()))
            ->withCount(['appointments as today_count' => fn ($q) => $q->whereDate('appointment_date', today())])
            ->orderBy('id')->get();
    }

    #[Computed]
    public function services()
    {
        return Service::query()->with('clinic')->orderBy('category')->orderBy('name_en')->paginate(25);
    }

    #[Computed]
    public function specialties()
    {
        return Specialty::query()->withCount('doctors')->orderBy('name_en')->get();
    }

    #[Computed]
    public function clinics()
    {
        return Clinic::query()->with('branch')->withCount('doctors')->where('branch_id', CurrentBranch::id())->orderBy('name_en')->get();
    }

    #[Computed]
    public function branches()
    {
        return Branch::query()->where('is_active', true)->get(['id', 'name_ar', 'name_en']);
    }

    private function authorizeManage(): void
    {
        Gate::authorize('catalog.manage');
    }

    public function edit(string $type, ?int $id = null): void
    {
        $this->authorizeManage();
        $this->resetValidation();
        $this->editing = $type;
        $this->editId = $id;
        $this->form = match ($type) {
            'doctor' => $this->doctorForm(Doctor::query()->whereHas('clinic', fn ($q) => $q->where('branch_id', CurrentBranch::id()))->findOrFail($id)),
            'service' => ($s = $id ? Service::findOrFail($id) : null)
                ? $s->only(['code', 'name_ar', 'name_en', 'category', 'clinic_id', 'price'])
                : ['code' => '', 'name_ar' => '', 'name_en' => '', 'category' => 'procedure', 'clinic_id' => '', 'price' => ''],
            'specialty' => ($sp = $id ? Specialty::findOrFail($id) : null) ? $sp->only(['name_ar', 'name_en']) : ['name_ar' => '', 'name_en' => ''],
            'clinic' => ($c = $id ? Clinic::findOrFail($id) : null) ? $c->only(['name_ar', 'name_en', 'branch_id']) : ['name_ar' => '', 'name_en' => '', 'branch_id' => CurrentBranch::id()],
            default => abort(404),
        };
    }

    private function doctorForm(Doctor $d): array
    {
        $h = $d->working_hours ?: config('clinic.working_hours');

        return [
            'clinic_id' => $d->clinic_id, 'specialty_id' => $d->specialty_id, 'slot_minutes' => $d->slot_minutes,
            'consultation_fee' => $d->consultation_fee, 'follow_up_fee' => $d->follow_up_fee, 'follow_up_days' => $d->follow_up_days,
            'commission_rate' => $d->commission_rate, 'start' => $h['start'], 'end' => $h['end'],
        ];
    }

    public function cancel(): void
    {
        $this->reset('editing', 'editId', 'form');
        $this->resetValidation();
    }

    public function save(AuditService $audit, CatalogService $catalog): void
    {
        $this->authorizeManage();
        $this->form = array_map(fn ($v) => is_string($v) && trim($v) === '' ? null : $v, $this->form);

        DB::transaction(function () use ($audit) {
            switch ($this->editing) {
                case 'doctor':
                    $d = $this->validate(SaveDoctorRequest::rulesFor('form'), [], SaveDoctorRequest::attributesFor('form'))['form'];
                    $doctor = Doctor::query()->whereHas('clinic', fn ($q) => $q->where('branch_id', CurrentBranch::id()))->findOrFail($this->editId);
                    $doctor->update([
                        'clinic_id' => $d['clinic_id'], 'specialty_id' => $d['specialty_id'], 'slot_minutes' => $d['slot_minutes'],
                        'consultation_fee' => $d['consultation_fee'], 'follow_up_fee' => $d['follow_up_fee'], 'follow_up_days' => $d['follow_up_days'],
                        'commission_rate' => $d['commission_rate'], 'working_hours' => ['start' => $d['start'], 'end' => $d['end']],
                    ]);
                    $audit->log('doctor.updated', $doctor);
                    break;
                case 'service':
                    $rules = SaveServiceRequest::rulesFor('form');
                    $rules['form.code'][] = \Illuminate\Validation\Rule::unique('services', 'code')->ignore($this->editId);
                    $d = $this->validate($rules, [], SaveServiceRequest::attributesFor('form'))['form'];
                    $s = Service::updateOrCreate(['id' => $this->editId], $d + ['is_active' => true]);
                    $audit->log($this->editId ? 'service.updated' : 'service.created', $s);
                    break;
                case 'specialty':
                    $d = $this->validate(SaveSpecialtyRequest::rulesFor('form'), [], SaveSpecialtyRequest::attributesFor('form'))['form'];
                    $audit->log('specialty.saved', Specialty::updateOrCreate(['id' => $this->editId], $d));
                    break;
                case 'clinic':
                    $d = $this->validate(SaveClinicRequest::rulesFor('form'), [], SaveClinicRequest::attributesFor('form'))['form'];
                    $audit->log('clinic.saved', Clinic::updateOrCreate(['id' => $this->editId], $d));
                    break;
            }
        });

        $catalog->flush();
        unset($this->doctors, $this->services, $this->specialties, $this->clinics);
        $this->cancel();
        $this->dispatch('toast', message: __('clinic.toast.saved'));
    }

    public function toggle(string $type, int $id, AuditService $audit, CatalogService $catalog): void
    {
        $this->authorizeManage();
        $model = match ($type) {
            'doctor' => Doctor::query()->whereHas('clinic', fn ($q) => $q->where('branch_id', CurrentBranch::id()))->findOrFail($id),
            'service' => Service::findOrFail($id),
            'specialty' => Specialty::findOrFail($id),
            'clinic' => Clinic::findOrFail($id),
            default => abort(404),
        };
        $model->update(['is_active' => ! $model->is_active]);
        $audit->log($type.'.toggled', $model, ['active' => $model->is_active]);
        $catalog->flush();
        unset($this->doctors, $this->services, $this->specialties, $this->clinics);
        $this->dispatch('toast', message: __('clinic.toast.saved'));
    }

    public function render()
    {
        return view('pages.doctors')->title(__('clinic.nav.doctors'));
    }
}
