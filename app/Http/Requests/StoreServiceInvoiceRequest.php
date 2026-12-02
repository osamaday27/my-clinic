<?php
namespace App\Http\Requests;

class StoreServiceInvoiceRequest extends AppFormRequest
{
    public function rules(): array
    {
        return [
            'patient_id' => ['required', 'integer', 'exists:patients,id'],
            'doctor_id' => ['nullable', 'integer', 'exists:doctors,id'],
            'lines' => ['required', 'array', 'min:1', 'max:30'],
            'lines.*.service_id' => ['required', 'integer', 'exists:services,id'],
            'lines.*.quantity' => ['required', 'integer', 'between:1,100'],
            'discount' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function attributes(): array
    {
        return ['patient_id' => __('clinic.ui.patient'), 'doctor_id' => __('clinic.ui.doctor'), 'lines' => __('clinic.ui.services'),
            'lines.*.service_id' => __('clinic.ui.service'), 'lines.*.quantity' => __('clinic.ui.qty'), 'discount' => __('clinic.ui.discount')];
    }
}
