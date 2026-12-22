<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BookingSuratRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'mode_booking' => ['required', 'in:satuan,paket'],
            'bidang_id' => ['required', 'exists:bidang,id'],
            'nama_pemohon' => ['required', 'string', 'max:255'],
            'alasan_backdate' => ['nullable', 'string', 'max:2000'],

            // Untuk mode satuan
            'tgl_surat' => ['required_if:mode_booking,satuan', 'nullable', 'date'],
            'penandatangan_id' => ['nullable', 'exists:penandatangan,id'],
            'jenis_id' => ['required_if:mode_booking,satuan', 'nullable', 'exists:jenis_surat,id'],
            'klasifikasi_id' => ['required_if:mode_booking,satuan', 'nullable', 'exists:klasifikasi,id'],
            'perihal' => ['required_if:mode_booking,satuan', 'nullable', 'string', 'max:500'],
            'jumlah' => ['required_if:mode_booking,satuan', 'nullable', 'integer', 'min:1', 'max:10'],

            // Untuk mode paket
            'nama_paket' => ['required_if:mode_booking,paket', 'nullable', 'string', 'max:255'],
            'items' => ['required_if:mode_booking,paket', 'array', 'min:1', 'max:20'],
            'items.*.jenis_id' => ['required_if:mode_booking,paket', 'exists:jenis_surat,id'],
            'items.*.klasifikasi_id' => ['required_if:mode_booking,paket', 'exists:klasifikasi,id'],
            'items.*.tgl_surat' => ['required_if:mode_booking,paket', 'date'],
            'items.*.penandatangan_id' => ['nullable', 'exists:penandatangan,id'],
            'items.*.perihal' => ['required_if:mode_booking,paket', 'string', 'max:500'],
        ];
    }
}