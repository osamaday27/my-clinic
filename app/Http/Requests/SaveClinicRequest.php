<?php
namespace App\Http\Requests;

class SaveClinicRequest extends AppFormRequest
{
    public function rules(): array
    {
        return ['name_ar' => ['required', 'string', 'max:120'], 'name_en' => ['required', 'string', 'max:120'], 'branch_id' => ['required', 'integer', 'exists:branches,id']];
    }

    public function attributes(): array
    {
        return ['name_ar' => __('clinic.ui.name_ar'), 'name_en' => __('clinic.ui.name_en_req'), 'branch_id' => __('clinic.ui.branch')];
    }
}
