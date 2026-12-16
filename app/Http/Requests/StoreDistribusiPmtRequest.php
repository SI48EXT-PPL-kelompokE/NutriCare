<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDistribusiPmtRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('access-module', ['distribusi_pmt', 'create']) ?? false;
    }

    public function rules(): array
    {
        return [
            'balita_id' => ['required', 'integer', 'exists:balita,id'],
            'paket_id' => ['required', 'integer', 'exists:paket_pmt,id'],
            'jumlah' => ['required', 'numeric', 'min:0.01', 'max:999999.99'],
            'status' => ['required', 'string', 'in:selesai,dijadwalkan,dibatalkan'],
            'handover_date' => ['required', 'date'],
            'signature_data' => ['nullable', 'string', 'regex:/^data:image\/(png|jpeg|jpg);base64,[A-Za-z0-9+\/=]+$/'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'balita_id.required' => 'Balita penerima PMT wajib dipilih atau dipindai melalui QR Code.',
            'balita_id.exists' => 'Data balita tidak ditemukan.',
            'paket_id.required' => 'Paket PMT wajib dipilih.',
            'paket_id.exists' => 'Paket PMT yang dipilih tidak ditemukan.',
            'jumlah.required' => 'Jumlah paket distribusi wajib diisi.',
            'jumlah.min' => 'Jumlah paket distribusi minimal 0.01.',
            'status.required' => 'Status distribusi wajib dipilih.',
            'status.in' => 'Status distribusi harus selesai, dijadwalkan, atau dibatalkan.',
            'handover_date.required' => 'Tanggal serah terima wajib diisi.',
            'signature_data.regex' => 'Format tanda tangan digital tidak valid.',
        ];
    }
}
