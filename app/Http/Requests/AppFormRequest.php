<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Base for all DocDesk form requests. Controllers type-hint the request as usual; Livewire components
 * reuse the very same rules via ::rulesFor('form') so validation lives in ONE place.
 */
abstract class AppFormRequest extends FormRequest
{
    /** Authorisation is enforced by route ability gates + policies; requests only validate. */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    abstract public function rules(): array;

    public static function rulesFor(string $prefix = ''): array
    {
        $rules = (new static)->rules();

        return $prefix === '' ? $rules : collect($rules)->mapWithKeys(fn ($r, $k) => ["$prefix.$k" => $r])->all();
    }

    public static function attributesFor(string $prefix = ''): array
    {
        $attrs = (new static)->attributes();

        return $prefix === '' ? $attrs : collect($attrs)->mapWithKeys(fn ($a, $k) => ["$prefix.$k" => $a])->all();
    }

    /** Trim strings and turn '' into null before validation. */
    protected function prepareForValidation(): void
    {
        $this->merge(array_map(fn ($v) => is_string($v) ? (trim($v) === '' ? null : trim($v)) : $v, $this->all()));
    }
}
