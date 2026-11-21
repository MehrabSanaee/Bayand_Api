<?php

namespace Modules\Loan\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CalculatorRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'monthlyIncome' => 'required|integer|min:0',
            'nowMonthlyInstallment' => 'required|integer|min:0',
            'requestedCredit' => 'required|integer|min:0',
            'paybackPeriod' => 'required|integer|min:0',
            'annualProfit' => 'required|integer',
        ];
    }

    public function messages()
    {
        return [
            // Messages for 'monthlyIncome'
            'monthlyIncome.required' => 'وارد کردن مبلغ درآمد ماهانه الزامی است.',
            'monthlyIncome.integer' => 'مبلغ درآمد ماهانه می بایست عدد صحیح باشد.',
            'monthlyIncome.min' => 'مبلغ درآمد ماهانه نمی تواند کمتر از صفر باشد.',

            // Messages for 'nowMonthlyInstallment'
            'nowMonthlyInstallment.required' => 'وارد کردن مبلغ اقساط ماهانه الزامی است.',
            'nowMonthlyInstallment.integer' => 'مبلغ اقساط ماهانه می بایست عدد صحیح باشد.',
            'nowMonthlyInstallment.min' => 'مبلغ اقساط ماهانه نمی تواند کمتر از صفر باشد.',

            // Messages for 'requestCredit'
            'requestedCredit.required' => 'وارد کردن مبلغ اعتبار درخواستی الزامی است.',
            'requestedCredit.integer' => 'مبلغ اعتبار درخواستی می بایست عدد صحیح باشد.',
            'requestedCredit.min' => 'مبلغ اعتبار درخواستی نمی تواند کمتر از صفر باشد.',
        ];
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }
}
