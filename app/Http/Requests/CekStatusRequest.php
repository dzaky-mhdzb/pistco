<?php

namespace App\Http\Requests;

use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;

class CekStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['no_hp' => Phone::normalize($this->input('no_hp'))]);
    }

    public function rules(): array
    {
        return [
            'no_hp' => ['required', 'string', 'regex:'.Phone::REGEX],
        ];
    }

    public function messages(): array
    {
        return ['no_hp.regex' => 'Format no. HP tidak valid. Contoh: 081234567890.'];
    }

    public function attributes(): array
    {
        return ['no_hp' => 'no. HP'];
    }
}
