<?php

namespace Selomic\EcomBridge\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InstallRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            // 'store_id' => ['required','nullable','integer','exists:stores,id'],
            'shop'     => ['required','string'],
        ];
    }
    public function authorize(): bool { return true; }
}
