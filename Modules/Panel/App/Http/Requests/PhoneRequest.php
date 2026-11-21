<?php

namespace Modules\Panel\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PhoneRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'phone'=> 'required|regex:/^09\d{9}$/',
        ];
    }

    public function messages()
    {
        return [
            'phone.required' => 'ورود شماره موبایل الزامی است.',
            'phone.regex' => 'فرمت شماره موبایل وارد شده درست نمی باشد.'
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
