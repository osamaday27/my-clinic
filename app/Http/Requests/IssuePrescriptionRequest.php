<?php
namespace App\Http\Requests;

class IssuePrescriptionRequest extends AppFormRequest
{
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:15'],
            'items.*.medicine_id' => ['required', 'integer', 'exists:medicines,id'],
            'items.*.dose' => ['required', 'string', 'max:60'],
            'items.*.frequency' => ['required', 'string', 'max:60'],
            'items.*.duration_days' => ['required', 'integer', 'min:1', 'max:365'],
            'items.*.instructions' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'language' => ['required', 'in:ar,en'],
        ];
    }

    public function attributes(): array
    {
        return ['items.*.medicine_id' => __('clinic.rx.medicine'), 'items.*.dose' => __('clinic.rx.dose'), 'items.*.frequency' => __('clinic.rx.frequency'),
            'items.*.duration_days' => __('clinic.rx.days'), 'notes' => __('clinic.ui.notes'), 'language' => __('clinic.ui.language_label')];
    }
}
