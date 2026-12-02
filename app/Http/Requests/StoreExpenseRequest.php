<?php
namespace App\Http\Requests;

use App\Models\Expense;
use Illuminate\Validation\Rule;

class StoreExpenseRequest extends AppFormRequest
{
    public function rules(): array
    {
        return [
            'category' => ['required', Rule::in(Expense::CATEGORIES)],
            'description' => ['required', 'string', 'max:200'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:10000000'],
            'spent_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ];
    }

    public function attributes(): array
    {
        return ['category' => __('clinic.ui.category'), 'description' => __('clinic.ui.description'), 'amount' => __('clinic.ui.amount'), 'spent_on' => __('clinic.ui.date')];
    }
}
