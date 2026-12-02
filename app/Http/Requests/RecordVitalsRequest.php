<?php
namespace App\Http\Requests;

class RecordVitalsRequest extends AppFormRequest
{
    public function rules(): array
    {
        return [
            'bp_systolic' => ['nullable', 'integer', 'between:50,260'],
            'bp_diastolic' => ['nullable', 'integer', 'between:30,160'],
            'heart_rate' => ['nullable', 'integer', 'between:20,250'],
            'temperature' => ['nullable', 'numeric', 'between:30,45'],
            'spo2' => ['nullable', 'integer', 'between:50,100'],
            'weight' => ['nullable', 'numeric', 'between:1,400'],
            'height' => ['nullable', 'numeric', 'between:30,250'],
            'blood_sugar' => ['nullable', 'integer', 'between:20,800'],
        ];
    }

    public function attributes(): array
    {
        return ['bp_systolic' => __('clinic.ui.systolic'), 'bp_diastolic' => __('clinic.ui.diastolic'), 'heart_rate' => __('clinic.ui.bpm'),
            'temperature' => __('clinic.ui.temp_c'), 'spo2' => 'SpO₂', 'weight' => __('clinic.ui.weight_kg'), 'height' => __('clinic.ui.height_cm'),
            'blood_sugar' => __('clinic.ui.sugar')];
    }
}
