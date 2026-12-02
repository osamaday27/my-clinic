<?php
namespace App\Http\Requests;

class SaveSettingsRequest extends AppFormRequest
{
    public function rules(): array
    {
        return [
            'center_name' => ['required', 'string', 'max:120'],
            'center_phone' => ['nullable', 'string', 'max:40'],
            'center_address' => ['nullable', 'string', 'max:255'],
            'currency' => ['required', 'string', 'max:6'],
            'consultation_fee' => ['required', 'numeric', 'between:0,100000'],
            'follow_up_fee' => ['required', 'numeric', 'between:0,100000'],
            'follow_up_days' => ['required', 'integer', 'between:0,90'],
            'rx_footer' => ['nullable', 'string', 'max:300'],
            'invoice_footer' => ['nullable', 'string', 'max:300'],
        ];
    }

    public function attributes(): array
    {
        return collect(array_keys($this->rules()))->mapWithKeys(fn ($k) => [$k => __('clinic.settings.'.$k)])->all();
    }
}
