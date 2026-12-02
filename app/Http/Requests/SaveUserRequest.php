<?php
namespace App\Http\Requests;

use App\Enums\Role;
use Illuminate\Validation\Rule;

class SaveUserRequest extends AppFormRequest
{
    public ?int $ignoreId = null;

    public static function rulesForUser(?int $ignoreId, string $prefix = 'form'): array
    {
        $rules = (new static)->rules();
        $rules['email'][] = Rule::unique('users', 'email')->ignore($ignoreId);

        return collect($rules)->mapWithKeys(fn ($r, $k) => ["$prefix.$k" => $r])->all();
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:150'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]{6,20}$/'],
            'role' => ['required', Rule::in(array_map(fn (Role $r) => $r->value, Role::assignable()))],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => __('clinic.ui.name'), 'email' => __('clinic.ui.email'), 'phone' => __('clinic.ui.phone'), 'role' => __('clinic.ui.role'), 'branch_id' => __('clinic.ui.branch')];
    }
}
