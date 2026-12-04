<?php

namespace App\Http\Requests;

use App\Models\PoPeriod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class PoPeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            'tanggal_buka' => ['required', 'date'],
            'tanggal_tutup' => ['required', 'date', 'after:tanggal_buka'],
            'tanggal_kirim' => ['required', 'date'],
            'kuota' => ['required', 'integer', 'min:1', 'max:100000'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                // Tanggal kirim tidak boleh sebelum hari PO ditutup.
                if (Carbon::parse($this->input('tanggal_kirim'))->lt(Carbon::parse($this->input('tanggal_tutup'))->startOfDay())) {
                    $validator->errors()->add('tanggal_kirim', 'Tanggal kirim tidak boleh sebelum tanggal tutup PO.');
                }

                // Saat edit, kuota tidak boleh lebih kecil dari porsi yang sudah dipesan.
                $period = $this->route('period');
                if ($period instanceof PoPeriod && (int) $this->input('kuota') < ($terpakai = $period->porsiTerpakai())) {
                    $validator->errors()->add('kuota', "Kuota minimal {$terpakai} porsi karena sudah dipesan sebanyak itu.");
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'nama' => 'nama periode',
            'tanggal_buka' => 'tanggal buka',
            'tanggal_tutup' => 'tanggal tutup',
            'tanggal_kirim' => 'tanggal kirim',
            'kuota' => 'kuota',
        ];
    }
}
