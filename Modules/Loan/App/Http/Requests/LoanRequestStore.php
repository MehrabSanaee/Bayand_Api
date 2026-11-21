<?php

namespace Modules\Loan\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoanRequestStore extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'requested_credit' => 'required|numeric|gt:0',
            'loan_id' => 'required|numeric|gt:0',
            'payback_period' => 'required|in:3,6,9,12,24',
        ];
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function messages(): array
    {
        return [
            'requested_credit.required' => 'وارد کردن مقدار مبلغ درخواستی  ضروری است.',
            'requested_credit.numeric' => 'مقدار  مبلغ درخواستی باید عددی باشد.',
            'payback_period.required' => 'مقدار مدت بازپرداخت  ضروری است.',
            'payback_period.in' => 'مقدار مدت باز پرداخت  باید یکی از اعداد ۳، ۶، ۹، ۱۲ یا ۲۴ باشد.',
        ];
    }
}
