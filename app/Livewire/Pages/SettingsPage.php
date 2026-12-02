<?php
namespace App\Livewire\Pages;

use App\Http\Requests\SaveSettingsRequest;
use App\Models\Branch;
use App\Services\AuditService;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;

class SettingsPage extends Component
{
    public array $prefs = [];
    public array $branch = ['name_ar' => '', 'name_en' => '', 'phone' => ''];
    public ?int $branchId = null;
    public bool $editingBranch = false;

    public function mount(SettingsService $settings): void
    {
        $this->prefs = $settings->all();
    }

    #[Computed]
    public function branches()
    {
        return Branch::query()->withCount('clinics')->orderBy('id')->get();
    }

    public function save(SettingsService $settings): void
    {
        Gate::authorize('settings.manage');
        $data = $this->validate(SaveSettingsRequest::rulesFor('prefs'), [], SaveSettingsRequest::attributesFor('prefs'))['prefs'];
        $settings->save($data);
        $this->dispatch('toast', message: __('clinic.toast.saved'));
    }

    public function editBranch(?int $id = null): void
    {
        Gate::authorize('settings.manage');
        $b = $id ? Branch::findOrFail($id) : null;
        $this->branchId = $id;
        $this->branch = ['name_ar' => (string) $b?->name_ar, 'name_en' => (string) $b?->name_en, 'phone' => (string) $b?->phone];
        $this->editingBranch = true;
    }

    public function saveBranch(AuditService $audit): void
    {
        Gate::authorize('settings.manage');
        $d = $this->validate(['branch.name_ar' => ['required', 'string', 'max:120'], 'branch.name_en' => ['required', 'string', 'max:120'], 'branch.phone' => ['nullable', 'string', 'max:20']], [],
            ['branch.name_ar' => __('clinic.ui.name_ar'), 'branch.name_en' => __('clinic.ui.name_en_req'), 'branch.phone' => __('clinic.ui.phone')])['branch'];
        $b = Branch::updateOrCreate(['id' => $this->branchId], $d);
        $audit->log('branch.saved', $b);
        Cache::forget('branches:active');
        $this->reset('editingBranch', 'branchId');
        unset($this->branches);
        $this->dispatch('toast', message: __('clinic.toast.saved'));
    }

    public function toggleBranch(int $id, AuditService $audit): void
    {
        Gate::authorize('settings.manage');
        $b = Branch::findOrFail($id);
        $b->update(['is_active' => ! $b->is_active]);
        $audit->log('branch.toggled', $b, ['active' => $b->is_active]);
        Cache::forget('branches:active');
        unset($this->branches);
    }

    public function render()
    {
        return view('pages.settings')->title(__('clinic.nav.settings'));
    }
}
