<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class BuatSuratRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool 
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'jenis_id' => ['required', 'exists:jenis_surat,id'],
            'klasifikasi_id' => ['required', 'exists:klasifikasi,id'],
            'bidang_id' => ['required', 'exists:bidang,id'],
            'penandatangan_id' => ['nullable', 'exists:penandatangan,id'],
            'nama_pemohon' => ['required', 'string', 'max:255'],
            'perihal' => ['required', 'string', 'max:500'],
            'tujuan' => ['required', 'string', 'max:2000'],
            'tgl_surat' => ['required', 'date'],
            'alasan_backdate' => [
                'nullable',
                'string',
                'max:2000',
            ],
            'keterangan' => ['nullable', 'string', 'max:2000'],
            'file' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
        ];
    }

    public function withValidator(\Illuminate\Validation\Validator $validator): void
    {
        $validator->sometimes('alasan_backdate', ['required', 'string', 'max:2000'], function (): bool {
            return $this->isBackdated();
        });
    }

    private function isBackdated(): bool
    {
        $timestamp = strtotime((string) $this->input('tgl_surat'));

        return $timestamp !== false && $timestamp < today()->timestamp;
    }
}
