<?php
namespace App\Http\Requests;

class SavePatientRequest extends AppFormRequest
{
    public const BLOOD_TYPES = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

    public function rules(): array
    {
        return [
            'name_ar' => ['required', 'string', 'max:120'],
            'name_en' => ['nullable', 'string', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s]{7,20}$/'],
            'national_id' => ['nullable', 'string', 'regex:/^[0-9]{8,20}$/'],
            'birth_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'gender' => ['nullable', 'in:male,female'],
            'blood_type' => ['nullable', 'in:'.implode(',', self::BLOOD_TYPES)],
            'allergies' => ['nullable', 'string', 'max:1000'],
            'chronic_conditions' => ['nullable', 'string', 'max:1000'],
            'insurance_company_id' => ['nullable', 'integer', 'exists:insurance_companies,id'],
            'insurance_number' => ['nullable', 'string', 'max:60'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name_ar' => __('clinic.ui.name_ar'), 'name_en' => __('clinic.ui.name_en'), 'phone' => __('clinic.ui.phone'), 'national_id' => __('clinic.ui.national_id'),
            'birth_date' => __('clinic.ui.birth_date'), 'gender' => __('clinic.ui.gender'), 'blood_type' => __('clinic.ui.blood_type'), 'allergies' => __('clinic.ui.allergy'),
            'chronic_conditions' => __('clinic.ui.chronic'), 'insurance_company_id' => __('clinic.ui.insurance'), 'insurance_number' => __('clinic.ui.ins_number'),
        ];
    }
}
