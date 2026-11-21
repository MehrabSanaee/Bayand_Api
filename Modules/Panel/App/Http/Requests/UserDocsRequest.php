<?php

namespace Modules\Panel\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UserDocsRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'type' => 'required|string|max:255',
            'document' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120', // 5MB
        ];
    }

    public function messages()
    {
        return [
            'type.required' => 'نوع مدرک الزامی است.',
            'document.required' => 'فایل مدرک الزامی است.',
            'document.mimes' => 'فایل باید یکی از فرمت‌های jpg, jpeg, png یا pdf باشد.',
            'document.max' => 'حداکثر حجم فایل باید 5MB باشد.',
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
