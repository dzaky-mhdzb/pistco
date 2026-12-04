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
        $this->merge([
            'kode' => strtoupper(trim((string) $this->input('kode'))),
            'no_hp' => Phone::normalize($this->input('no_hp')),
        ]);
    }

    public function rules(): array
    {
        return [
            'kode' => ['required', 'string', 'max:20'],
            'no_hp' => ['required', 'string', 'max:20'],
        ];
    }

    public function attributes(): array
    {
        return ['kode' => 'kode pesanan', 'no_hp' => 'no. HP'];
    }
}
