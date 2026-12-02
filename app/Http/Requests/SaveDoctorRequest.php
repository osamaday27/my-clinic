<?php
namespace App\Http\Requests;

class SaveDoctorRequest extends AppFormRequest
{
    public function rules(): array
    {
        return [
            'clinic_id' => ['required', 'integer', 'exists:clinics,id'],
            'specialty_id' => ['nullable', 'integer', 'exists:specialties,id'],
            'slot_minutes' => ['required', 'integer', 'between:5,120'],
            'consultation_fee' => ['nullable', 'numeric', 'between:0,100000'],
            'follow_up_fee' => ['nullable', 'numeric', 'between:0,100000'],
            'follow_up_days' => ['required', 'integer', 'between:0,90'],
            'commission_rate' => ['required', 'numeric', 'between:0,100'],
            'start' => ['required', 'date_format:H:i'],
            'end' => ['required', 'date_format:H:i', 'after:start'],
        ];
    }

    public function attributes(): array
    {
        return ['clinic_id' => __('clinic.ui.clinic'), 'specialty_id' => __('clinic.ui.specialty'), 'slot_minutes' => __('clinic.ui.slot_minutes'),
            'consultation_fee' => __('clinic.ui.consultation_fee'), 'follow_up_fee' => __('clinic.ui.follow_up_fee'), 'follow_up_days' => __('clinic.ui.follow_up_days'),
            'commission_rate' => __('clinic.ui.commission'), 'start' => __('clinic.ui.shift_start'), 'end' => __('clinic.ui.shift_end')];
    }
}
