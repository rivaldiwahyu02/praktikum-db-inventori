<?php

namespace App\Http\Requests\Transaksi;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransaksiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nomor_transaksi' => ['required', 'string', 'max:40'],
            'tanggal' => ['sometimes', 'required', 'date'],
            'jenis' => ['required', Rule::in(['MASUK', 'KELUAR', 'PENYESUAIAN', 'RETUR_DARI_PENGGUNA', 'RETUR_KE_PEMASOK', 'KOMPENSASI'])],
            'keterangan' => ['nullable', 'string', 'max:65535'],
            'alasan' => ['required_if:jenis,PENYESUAIAN,RETUR_DARI_PENGGUNA,RETUR_KE_PEMASOK,KOMPENSASI', 'nullable', 'string', 'max:500'],
            'id_transaksi_asal' => ['required_if:jenis,RETUR_DARI_PENGGUNA,RETUR_KE_PEMASOK,KOMPENSASI', 'nullable', 'integer', 'exists:transaksi,id_transaksi'],
            'details' => ['required', 'array', 'min:1'],
            'details.*.id_barang' => ['required', 'integer', 'exists:barang,id_barang'],
            'details.*.jumlah' => ['required', 'string', 'numeric', 'decimal:0,3', 'gt:0', 'max:999999999.999'],
            'details.*.id_detail_asal' => ['required_if:jenis,RETUR_DARI_PENGGUNA,RETUR_KE_PEMASOK,KOMPENSASI', 'nullable', 'integer', 'exists:detail_transaksi,id_detail'],
            'details.*.kondisi_barang' => ['required_if:jenis,RETUR_DARI_PENGGUNA', 'nullable', Rule::in(['LAYAK', 'KARANTINA', 'RUSAK'])],
            'id_user' => ['prohibited'],
            'arah_stok' => ['prohibited'],
            'stok_tersedia' => ['prohibited'],
            'status_posting' => ['prohibited'],
            'posted_by' => ['prohibited'],
            'posted_at' => ['prohibited'],
            'details.*.arah_stok' => ['prohibited'],
            'details.*.satuan_snapshot' => ['prohibited'],
            'details.*.kode_barang_snapshot' => ['prohibited'],
            'details.*.nama_barang_snapshot' => ['prohibited'],
            'details.*.kondisi_barang' => Rule::when(
                $this->input('jenis') === 'RETUR_DARI_PENGGUNA',
                ['required', Rule::in(['LAYAK', 'KARANTINA', 'RUSAK'])],
                ['prohibited'],
            ),
            'details.*.jumlah_fisik' => ['prohibited'],
        ];
    }
}
