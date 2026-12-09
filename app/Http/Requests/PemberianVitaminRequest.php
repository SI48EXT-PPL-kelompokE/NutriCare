<?php

namespace App\Http\Requests;

use App\Models\Balita;
use App\Models\PemberianVitamin;
use App\Services\AturanPemberianVitaminService;
use App\Services\PemberianVitaminService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class PemberianVitaminRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            foreach (['balita_id', 'jenis_vit', 'date'] as $field) {
                if ($validator->errors()->has($field)) {
                    return;
                }
            }

            $balita = Balita::find($this->input('balita_id'));
            if ($balita === null) {
                return;
            }

            $dosis = $this->input('dosis');
            $aturanVitamin = app(AturanPemberianVitaminService::class);
            $kesalahan = $aturanVitamin->periksa(
                $this->string('jenis_vit')->toString(),
                CarbonImmutable::parse($this->input('date'), config('app.timezone')),
                $balita->birth_date,
                is_string($dosis) ? $dosis : null
            );

            foreach ($kesalahan as $field => $pesan) {
                if (! $validator->errors()->has($field)) {
                    $validator->errors()->add($field, $pesan);
                }
            }

            if ($kesalahan !== [] || $validator->errors()->any()) {
                return;
            }

            $routeVitamin = $this->route('vitamin');
            $ignoreId = $routeVitamin instanceof PemberianVitamin
                ? (int) $routeVitamin->getKey()
                : null;
            $layananPemberianVitamin = app(PemberianVitaminService::class);
            $duplikat = $layananPemberianVitamin->cariDuplikat(
                (int) $balita->getKey(),
                $this->string('jenis_vit')->toString(),
                $this->input('date'),
                $ignoreId
            );

            if ($duplikat !== null) {
                $validator->errors()->add(
                    'jenis_vit',
                    $layananPemberianVitamin->pesanDuplikat($duplikat)
                );
                $this->session()->flash(
                    'pemberianVitaminDuplikat',
                    $layananPemberianVitamin->infoDuplikat($duplikat)
                );
            }
        });
    }

    public function rules(): array
    {
        $jenis = collect(config('vitamin.jenis', []))->pluck('nama')->all();

        return [
            'balita_id' => ['required', 'integer', Rule::exists('balita', 'id')],
            'jenis_vit' => ['required', 'string', Rule::in($jenis)],
            'date' => [
                'required',
                'date',
                'before_or_equal:today',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $balita = Balita::find($this->input('balita_id'));
                    if ($balita && $value < $balita->birth_date->format('Y-m-d')) {
                        $fail('Tanggal pemberian tidak boleh sebelum tanggal lahir balita.');
                    }
                },
            ],
            'dosis' => ['required', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'balita_id.required' => 'Balita harus dipilih.',
            'balita_id.exists' => 'Balita yang dipilih tidak valid.',
            'jenis_vit.required' => 'Jenis vitamin atau suplemen harus dipilih.',
            'jenis_vit.in' => 'Jenis vitamin atau suplemen tidak valid.',
            'date.required' => 'Tanggal pemberian harus diisi.',
            'date.date' => 'Format tanggal pemberian tidak valid.',
            'date.before_or_equal' => 'Tanggal pemberian tidak boleh di masa depan.',
            'dosis.required' => 'Dosis harus diisi.',
            'dosis.string' => 'Dosis harus berupa teks.',
            'dosis.max' => 'Dosis maksimal 100 karakter.',
        ];
    }

    public function attributes(): array
    {
        return [
            'balita_id' => 'balita',
            'jenis_vit' => 'jenis vitamin atau suplemen',
            'date' => 'tanggal pemberian',
            'dosis' => 'dosis',
        ];
    }
}
