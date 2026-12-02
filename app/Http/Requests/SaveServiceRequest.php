<?php
namespace App\Http\Requests;

use App\Models\Service;
use Illuminate\Validation\Rule;

class SaveServiceRequest extends AppFormRequest
{
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9\-]+$/'],
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'category' => ['required', Rule::in(Service::CATEGORIES)],
            'clinic_id' => ['nullable', 'integer', 'exists:clinics,id'],
            'price' => ['required', 'numeric', 'between:0,1000000'],
        ];
    }

    public function attributes(): array
    {
        return ['code' => __('clinic.ui.code'), 'name_ar' => __('clinic.ui.name_ar'), 'name_en' => __('clinic.ui.name_en_req'),
            'category' => __('clinic.ui.category'), 'clinic_id' => __('clinic.ui.clinic'), 'price' => __('clinic.ui.price')];
    }
}
