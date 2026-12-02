<?php
namespace App\Http\Requests;

class SaveSpecialtyRequest extends AppFormRequest
{
    public function rules(): array
    {
        return ['name_ar' => ['required', 'string', 'max:120'], 'name_en' => ['required', 'string', 'max:120']];
    }

    public function attributes(): array
    {
        return ['name_ar' => __('clinic.ui.name_ar'), 'name_en' => __('clinic.ui.name_en_req')];
    }
}
