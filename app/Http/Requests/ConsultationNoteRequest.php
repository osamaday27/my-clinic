<?php
namespace App\Http\Requests;

class ConsultationNoteRequest extends AppFormRequest
{
    public function rules(): array
    {
        return [
            'complaint' => ['nullable', 'string', 'max:2000'],
            'examination' => ['nullable', 'string', 'max:3000'],
            'diagnosis' => ['required', 'string', 'max:1000'],
            'icd_code' => ['nullable', 'string', 'max:12', 'regex:/^[A-Z][0-9]{2}(\.[0-9A-Z]{1,4})?$/'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return ['complaint' => __('clinic.ui.complaint'), 'examination' => __('clinic.ui.examination'), 'diagnosis' => __('clinic.ui.diagnosis'),
            'icd_code' => __('clinic.ui.icd'), 'notes' => __('clinic.ui.clin_notes')];
    }
}
