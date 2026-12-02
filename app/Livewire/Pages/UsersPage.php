<?php
namespace App\Livewire\Pages;

use App\Enums\Role;
use App\Http\Requests\SaveUserRequest;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Staff accounts, the RBAC permissions matrix, and the audit trail. */
class UsersPage extends Component
{
    use WithPagination;

    #[Url]
    public string $tab = 'users';
    public string $search = '';
    public string $roleFilter = '';
    public string $auditAction = '';

    public bool $editing = false;
    public ?int $editId = null;
    public array $form = ['name' => '', 'email' => '', 'phone' => '', 'role' => 'reception', 'branch_id' => ''];
    public ?string $tempPassword = null;

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['users', 'roles', 'audit'], true) ? $tab : 'users';
        $this->resetPage();
    }

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingRoleFilter(): void { $this->resetPage(); }
    public function updatingAuditAction(): void { $this->resetPage(); }

    #[Computed]
    public function users()
    {
        $t = trim($this->search);

        return User::query()->with('branch')->where('role', '!=', Role::Patient->value)
            ->when($t !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%'.addcslashes($t, '%_\\').'%')->orWhere('email', 'like', '%'.addcslashes($t, '%_\\').'%')))
            ->when($this->roleFilter, fn ($q, $r) => $q->where('role', $r))
            ->orderBy('role')->orderBy('name')->paginate(15);
    }

    #[Computed]
    public function roleCounts()
    {
        return User::query()->where('role', '!=', Role::Patient->value)->selectRaw('role, COUNT(*) as c')->groupBy('role')->pluck('c', 'role');
    }

    #[Computed]
    public function logs()
    {
        return AuditLog::query()->with('user:id,name,role')
            ->when($this->auditAction, fn ($q, $a) => $q->where('action', 'like', addcslashes($a, '%_\\').'%'))
            ->latest('id')->simplePaginate(20);
    }

    #[Computed]
    public function branches()
    {
        return Branch::query()->where('is_active', true)->get(['id', 'name_ar', 'name_en']);
    }

    public function create(): void
    {
        Gate::authorize('users.manage');
        $this->resetValidation();
        $this->reset('editId', 'tempPassword');
        $this->form = ['name' => '', 'email' => '', 'phone' => '', 'role' => 'reception', 'branch_id' => (string) (auth()->user()->branch_id ?? '')];
        $this->editing = true;
    }

    public function edit(int $id): void
    {
        Gate::authorize('users.manage');
        $u = User::query()->where('role', '!=', Role::Patient->value)->findOrFail($id);
        $this->resetValidation();
        $this->reset('tempPassword');
        $this->editId = $id;
        $this->form = ['name' => $u->name, 'email' => $u->email, 'phone' => (string) $u->phone, 'role' => $u->role->value, 'branch_id' => (string) ($u->branch_id ?? '')];
        $this->editing = true;
    }

    public function save(UserService $svc): void
    {
        Gate::authorize('users.manage');
        $this->validate(SaveUserRequest::rulesForUser($this->editId), [], SaveUserRequest::attributesFor('form'));
        $user = $this->editId ? User::query()->where('role', '!=', Role::Patient->value)->findOrFail($this->editId) : null;
        [, $temp] = $svc->save($user, $this->form, auth()->user());
        $this->tempPassword = $temp;
        $this->editing = $temp !== null;     // keep the modal open to show the one-time password
        unset($this->users, $this->roleCounts);
        $this->dispatch('toast', message: __('clinic.toast.saved'));
    }

    public function resetPassword(int $id, UserService $svc): void
    {
        Gate::authorize('users.manage');
        $u = User::query()->where('role', '!=', Role::Patient->value)->findOrFail($id);
        abort_if($u->isSuperAdmin() && ! auth()->user()->isSuperAdmin(), 403);
        $this->editId = $id;
        $this->form = ['name' => $u->name, 'email' => $u->email, 'phone' => (string) $u->phone, 'role' => $u->role->value, 'branch_id' => (string) ($u->branch_id ?? '')];
        $this->tempPassword = $svc->resetPassword($u);
        $this->editing = true;
    }

    public function toggle(int $id, UserService $svc): void
    {
        Gate::authorize('users.manage');
        $svc->toggle(User::query()->where('role', '!=', Role::Patient->value)->findOrFail($id), auth()->user());
        unset($this->users);
        $this->dispatch('toast', message: __('clinic.toast.saved'));
    }

    public function close(): void
    {
        $this->reset('editing', 'editId', 'tempPassword');
    }

    public function render()
    {
        return view('pages.users')->title(__('clinic.nav.users'));
    }
}
