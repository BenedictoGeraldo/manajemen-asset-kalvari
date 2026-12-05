<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDataAsetRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nama_aset' => 'required|string|max:200',
            'kategori_id' => 'required|exists:master_kategori,id',
            'deskripsi_aset' => 'nullable|string',
            'gambar_aset' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048',
            'hapus_gambar_aset' => 'nullable|boolean',
            'ukuran' => 'nullable|string|max:100',
            'deskripsi_ukuran_bentuk' => 'nullable|string',
            'lokasi_id' => 'required|exists:master_lokasi,id',
            'kegunaan' => 'nullable|string',
            'label_penggunaan' => 'nullable|string',
            'keterangan_kegunaan' => 'nullable|string',
            'jumlah_barang' => 'required|integer|min:1',
            'tipe_grup' => 'nullable|in:individual,set,grup',
            'tipe_grup_v2' => 'nullable|string',
            'keterangan_tipe_grup' => 'nullable|string',
            'nilai_budget' => 'nullable|numeric|min:0',
            'sumber_dana' => 'nullable|string',
            'keterangan_budget' => 'nullable|string',
            'pengelola_id' => 'required|exists:master_pengelola,id',
            'status_kepemilikan' => 'nullable|in:milik_gereja,milik_pribadi',
            'pemilik_user_id' => 'nullable|integer|exists:users,id',
            'nama_pemilik' => [
                'nullable',
                'string',
                'max:150',
                Rule::requiredIf(fn () => $this->input('status_kepemilikan') === 'milik_pribadi' && !$this->filled('pemilik_user_id')),
            ],
            'kontak_pemilik' => 'nullable|string|max:50',
            'tahun_pengadaan' => 'required|integer|min:1900|max:' . (date('Y') + 1),
            'nilai_pengadaan_total' => 'nullable|numeric|min:0',
            'nilai_pengadaan_per_unit' => 'nullable|numeric|min:0',
            'kondisi_id' => 'required|exists:master_kondisi,id',
            'department_id' => 'required|exists:departments,id',
            'ukuran_label' => 'nullable|string',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nama_aset' => 'nama aset',
            'kategori_id' => 'kategori',
            'deskripsi_aset' => 'deskripsi aset',
            'gambar_aset' => 'gambar aset',
            'hapus_gambar_aset' => 'hapus gambar aset',
            'lokasi_id' => 'lokasi',
            'kegunaan' => 'kegunaan',
            'jumlah_barang' => 'jumlah barang',
            'tipe_grup' => 'tipe grup',
            'pengelola_id' => 'pengelola',
            'status_kepemilikan' => 'status kepemilikan',
            'pemilik_user_id' => 'akun pemilik',
            'nama_pemilik' => 'nama pemilik',
            'kontak_pemilik' => 'kontak pemilik',
            'tahun_pengadaan' => 'tahun pengadaan',
            'nilai_pengadaan_total' => 'nilai pengadaan total',
            'nilai_pengadaan_per_unit' => 'nilai pengadaan per unit',
            'kondisi_id' => 'kondisi',
            'department_id' => 'departemen',
        ];
    }
}
