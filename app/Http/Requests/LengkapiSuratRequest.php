<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class LengkapiSuratRequest extends FormRequest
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
            'perihal' => ['required', 'string', 'max:500'],
            'tujuan' => ['required', 'string', 'max:2000'],
            'tgl_surat' => ['required', 'date'],
            'penandatangan_id' => ['required', 'exists:penandatangan,id'],
            'alasan_backdate' => ['nullable', 'string', 'max:2000'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
            'file' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
        ];
    }

    public function withValidator(\Illuminate\Validation\Validator $validator): void
    {
        $validator->sometimes('alasan_backdate', ['required', 'string', 'max:2000'], function (): bool {
            $timestamp = strtotime((string) $this->input('tgl_surat'));

            return $timestamp !== false && $timestamp < today()->timestamp;
        });
    }
}
