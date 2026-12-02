<?php
namespace App\Enums;

enum Role: string
{
    case SuperAdmin = 'super_admin';
    case Manager = 'manager';
    case Reception = 'reception';
    case Doctor = 'doctor';
    case Nurse = 'nurse';
    case Pharmacist = 'pharmacist';
    case Accountant = 'accountant';
    case Patient = 'patient';

    public function label(): string
    {
        return __('clinic.roles.'.$this->value);
    }

    /** Administrative roles: may switch branch and are never locked out of management screens. */
    public function isAdmin(): bool
    {
        return $this === self::SuperAdmin || $this === self::Manager;
    }

    /** @return array<int,string> staff roles allowed into the dashboard */
    public static function staff(): array
    {
        return array_map(fn (self $r) => $r->value, array_filter(self::cases(), fn (self $r) => $r !== self::Patient));
    }

    /** @return array<int,self> roles that can be assigned from the Users screen */
    public static function assignable(): array
    {
        return array_values(array_filter(self::cases(), fn (self $r) => $r !== self::Patient));
    }
}

/*
SYSTEM DESIGN:
Backed PHP enum = single source of truth for RBAC roles. super_admin bypasses every Gate via Gate::before (never locked out). Fine-grained abilities live in config/permissions.php.

DATA STRUCTURE:
Enum (closed set of 8 constants) cast on users.role.
*/
