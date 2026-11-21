<?php

namespace Modules\Panel\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CodeRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'code' => 'required|digits:5',
            'phone' => 'required|regex:/^09\d{9}$/',
        ];
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function messages()
    {
        return [
            'code.required' => 'ورود کد تایید الزامی است.',
            'code.digits' => 'کد تایید وارد شده صحیح نمی باشد.',
            'phone.required' => 'ورود شماره موبایل الزامی است.',
            'phone.regex' => 'فرمت شماره موبایل وارد شده درست نمی باشد.'
        ];
    }
}
