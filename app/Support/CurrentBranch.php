<?php
namespace App\Support;

use App\Enums\Role;
use App\Models\Branch;

class CurrentBranch
{
    /** Non-managers are LOCKED to their own branch; managers may switch via the top bar. */
    public static function id(): ?int
    {
        $user = auth()->user();
        if (! $user) {
            return null;
        }
        if (! $user->role->isAdmin()) {
            // Staff are locked to their own branch. Legacy accounts without one fall back to the main branch
            // (never null -> no TypeError in services that require a branch).
            return $user->branch_id ?: self::defaultBranch();
        }

        return session('branch_id') ?: $user->branch_id ?: self::defaultBranch();
    }

    /** First active branch (memoised per request). */
    public static function defaultBranch(): ?int
    {
        $id = once(fn () => Branch::query()->where('is_active', true)->orderBy('id')->value('id') ?? Branch::query()->orderBy('id')->value('id'));

        return $id !== null ? (int) $id : null;
    }

    /** Branch id for write operations: fails with a friendly validation error instead of a TypeError when no branch exists. */
    public static function require(): int
    {
        return self::id() ?? throw \Illuminate\Validation\ValidationException::withMessages(['shift' => __('clinic.errors.no_branch')]);
    }
}

/*
SYSTEM DESIGN:
Tenant-style data partition resolved server-side. The branch id is NEVER taken from request input for non-managers (prevents horizontal privilege escalation).

DATA STRUCTURE:
Single resolved scalar per request; session stores the manager's choice.
*/
