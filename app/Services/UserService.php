<?php
namespace App\Services;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UserService
{
    public function __construct(private AuditService $audit) {}

    /** @return array{0: User, 1: ?string} user + generated temporary password (when none was given) */
    public function save(?User $user, array $data, User $by): array
    {
        $role = Role::from($data['role']);
        if ($role === Role::SuperAdmin && ! $by->isSuperAdmin()) {
            throw ValidationException::withMessages(['role' => __('clinic.errors.role_forbidden')]);
        }
        if ($user && $user->id === $by->id && $role !== $user->role) {
            throw ValidationException::withMessages(['role' => __('clinic.errors.self_role')]);
        }

        return DB::transaction(function () use ($user, $data, $by, $role) {
            $temp = null;
            $attrs = [
                'name' => trim($data['name']), 'email' => mb_strtolower(trim($data['email'])), 'phone' => $data['phone'] ?: null,
                'role' => $role->value, 'branch_id' => $data['branch_id'] ?: null,
            ];
            if ($user) {
                $user->update($attrs);
                $this->audit->log('user.updated', $user, ['role' => $role->value]);
            } else {
                $temp = Str::password(12, symbols: false);
                $user = User::create($attrs + ['password' => $temp, 'is_active' => true, 'must_change_password' => false]);
                $this->audit->log('user.created', $user, ['role' => $role->value]);
            }

            return [$user, $temp];
        });
    }

    public function resetPassword(User $user): string
    {
        $temp = Str::password(12, symbols: false);
        DB::transaction(function () use ($user, $temp) {
            $user->update(['password' => $temp]);
            $this->audit->log('user.password_reset', $user);
        });

        return $temp;
    }

    public function toggle(User $user, User $by): User
    {
        if ($user->id === $by->id) {
            throw ValidationException::withMessages(['user' => __('clinic.errors.self_lock')]);
        }
        if ($user->isSuperAdmin() && ! $by->isSuperAdmin()) {
            throw ValidationException::withMessages(['user' => __('clinic.errors.role_forbidden')]);
        }
        $user->update(['is_active' => ! $user->is_active]);
        $this->audit->log($user->is_active ? 'user.enabled' : 'user.disabled', $user);

        return $user;
    }
}

/*
SYSTEM DESIGN:
Staff account management. Guards: only a super admin can grant super_admin; nobody can lock out or demote themselves.

DATA STRUCTURE:
users row + audit trail.
*/
