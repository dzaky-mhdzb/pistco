<?php

namespace App\Http\Requests;

use App\Enums\OrderMethod;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nama_pembeli' => trim((string) $this->input('nama_pembeli')),
            'no_hp' => Phone::normalize($this->input('no_hp')),
        ]);
    }

    public function rules(): array
    {
        return [
            'nama_pembeli' => ['required', 'string', 'min:2', 'max:100'],
            'no_hp' => ['required', 'string', 'regex:'.Phone::REGEX],
            'metode' => ['required', Rule::enum(OrderMethod::class)],
            'alamat' => ['nullable', 'required_if:metode,diantar', 'string', 'max:500'],
            'latitude' => ['nullable', 'required_if:metode,diantar', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_if:metode,diantar', 'numeric', 'between:-180,180'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'no_hp.regex' => 'Format no. HP tidak valid. Contoh: 081234567890.',
            'alamat.required_if' => 'Alamat wajib diisi jika memilih diantar.',
            'latitude.required_if' => 'Tandai lokasi kamu di peta jika memilih diantar.',
            'longitude.required_if' => 'Tandai lokasi kamu di peta jika memilih diantar.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_pembeli' => 'nama',
            'no_hp' => 'no. HP',
            'metode' => 'metode pengambilan',
        ];
    }
}
