@extends('layouts.main')

@section('title', 'Detail Aset - ' . $aset->nama_aset)
@section('page-title', 'Detail Aset')

@section('content')
<div class="p-6">
    <x-session-alerts />

    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
        <div>
            <div class="flex items-center gap-2 flex-wrap">
                <h3 class="text-2xl font-bold text-gray-800">{{ $aset->nama_aset }}</h3>
                @if($aset->isMilikPribadi())
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-200">
                        Milik Pribadi / Titipan
                    </span>
                @endif
            </div>
            <p class="text-sm text-gray-600 mt-1">Kode: {{ $aset->kode_aset }}</p>
        </div>
        <div class="flex space-x-2">
            @if(auth()->user()->is_super_admin || auth()->user()->hasPermission('data-aset.edit'))
            <a href="{{ route('data-aset.edit', $aset->id) }}" data-navigate
               class="btn-b-sm">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
                Edit
            </a>
            @endif
            <a href="{{ route('data-aset.index') }}" data-navigate
               class="btn-c-sm">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                Kembali
            </a>
        </div>
    </div>

    <!-- Detail Content -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Info -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Informasi Dasar -->
            <div class="bg-white rounded-lg shadow p-6">
                <h4 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Informasi Dasar</h4>
                @if($aset->gambar_aset_base64)
                    <div class="mb-4">
                        <label class="text-sm font-medium text-gray-500">Gambar Aset</label>
                        <div class="mt-2 rounded-lg overflow-hidden border border-gray-200 bg-gray-50 p-2">
                            <img src="{{ $aset->gambar_aset_base64 }}" alt="Gambar {{ $aset->nama_aset }}" class="max-h-72 w-auto object-contain mx-auto rounded">
                        </div>
                    </div>
                @endif
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="text-sm font-medium text-gray-500">Kode Aset</label>
                        <p class="mt-1 text-gray-900">{{ $aset->kode_aset }}</p>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-500">Nama Aset</label>
                        <p class="mt-1 text-gray-900">{{ $aset->nama_aset }}</p>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-500">Kategori</label>
                        <p class="mt-1">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-800">
                                {{ $aset->kategori->nama_kategori }}
                            </span>
                        </p>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-500">Departemen</label>
                        <p class="mt-1 text-gray-900">{{ $aset->department ? $aset->department->name : '-' }}</p>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-500">Tahun Pengadaan</label>
                        <p class="mt-1 text-gray-900">{{ $aset->tahun_pengadaan }}</p>
                    </div>
                    <div class="md:col-span-2">
                        <label class="text-sm font-medium text-gray-500">Deskripsi Aset</label>
                        <p class="mt-1 text-gray-900">{{ $aset->deskripsi_aset ?? '-' }}</p>
                    </div>
                </div>
            </div>

            <!-- Ukuran & Bentuk -->
            <div class="bg-white rounded-lg shadow p-6">
                <h4 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Ukuran & Bentuk</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="text-sm font-medium text-gray-500">Skala Ukuran</label>
                        <p class="mt-1 text-gray-900">
                             @if($aset->ukuran_label)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-indigo-100 text-indigo-800">
                                    {{ $aset->ukuran_label }}
                                </span>
                             @else
                                -
                             @endif
                        </p>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-500">Detail Ukuran (Dimensi)</label>
                        <p class="mt-1 text-gray-900">{{ $aset->ukuran ?? '-' }}</p>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-500">Deskripsi Ukuran/Bentuk</label>
                        <p class="mt-1 text-gray-900">{{ $aset->deskripsi_ukuran_bentuk ?? '-' }}</p>
                    </div>
                </div>
            </div>

            <!-- Lokasi & Kegunaan -->
            <div class="bg-white rounded-lg shadow p-6">
                <h4 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Lokasi & Kegunaan</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="text-sm font-medium text-gray-500">Lokasi</label>
                        <p class="mt-1 text-gray-900">{{ $aset->lokasi->nama_lokasi }}</p>
                        <p class="text-sm text-gray-500">{{ $aset->lokasi->lokasi_lengkap }}</p>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-500">Kondisi</label>
                        @if($aset->kondisi)
                            <p class="mt-1">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-{{ $aset->kondisi->kode_warna }}-100 text-{{ $aset->kondisi->kode_warna }}-800">
                                    {{ $aset->kondisi->nama_kondisi }}
                                </span>
                            </p>
                            <p class="text-sm text-gray-500 mt-1">{{ $aset->kondisi->keterangan }}</p>
                        @else
                            <p class="mt-1 text-gray-900">-</p>
                        @endif
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-500">Kategori Penggunaan</label>
                        <p class="mt-1 text-gray-900">
                            @if($aset->label_penggunaan)
                                <span class="font-bold text-blue-600">{{ $aset->label_penggunaan }}</span>
                                @php
                                    $usageLabels = [
                                        'A' => 'Lokasi tetap tidak berubah',
                                        'B' => 'Lokasi berubah saat digunakan, penyimpanan tetap',
                                        'C' => 'Frekuensi berpindah dan menetap tinggi',
                                        'D' => 'Melekat pada PIC/Seseorang'
                                    ];
                                @endphp
                                <span class="text-sm text-gray-600">- {{ $usageLabels[$aset->label_penggunaan] ?? '' }}</span>
                            @else
                                -
                            @endif
                        </p>
                    </div>
                    <div class="md:col-span-2">
                        <label class="text-sm font-medium text-gray-500">Fungsi / Kegunaan</label>
                        <p class="mt-1 text-gray-900">{{ $aset->kegunaan }}</p>
                        @if($aset->keterangan_kegunaan)
                            <p class="text-sm text-gray-500 mt-1">{{ $aset->keterangan_kegunaan }}</p>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Jumlah & Tipe -->
            <div class="bg-white rounded-lg shadow p-6">
                <h4 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Jumlah & Tipe</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="text-sm font-medium text-gray-500">Jumlah Barang</label>
                        <p class="mt-1 text-2xl font-bold text-gray-900">{{ $aset->jumlah_barang }}</p>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-500">Tipe Grup</label>
                        <p class="mt-1">
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800">
                                {{ $aset->tipe_grup_v2 ?? 'Singular' }}
                            </span>
                        </p>
                        @if($aset->keterangan_tipe_grup)
                            <p class="text-sm text-gray-500 mt-1">{{ $aset->keterangan_tipe_grup }}</p>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Anggaran & Nilai -->
            <div class="bg-white rounded-lg shadow p-6">
                <h4 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Anggaran & Nilai Pengadaan</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="text-sm font-medium text-gray-500">Sumber Dana</label>
                        <p class="mt-1 text-gray-900 font-semibold">{{ $aset->sumber_dana ?? '-' }}</p>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-500">Nilai Anggaran</label>
                        <p class="mt-1 text-gray-900">{{ $aset->nilai_budget ? 'Rp ' . number_format((float)$aset->nilai_budget, 0, ',', '.') : '-' }}</p>
                        @if($aset->keterangan_budget)
                            <p class="text-sm text-gray-500 mt-1">{{ $aset->keterangan_budget }}</p>
                        @endif
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-500">Nilai Pengadaan Total</label>
                        <p class="mt-1 text-lg font-semibold text-green-600">{{ $aset->nilai_total_formatted }}</p>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-500">Nilai Per Unit</label>
                        <p class="mt-1 text-gray-900">{{ $aset->nilai_per_unit_formatted }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            <!-- QR Code -->
            <div class="bg-white rounded-lg shadow p-6 text-center">
                <h4 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2 text-left">QR Code Aset</h4>
                <div class="inline-block p-2 bg-white border border-gray-200 rounded-xl mb-3 shadow-sm">
                    {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(160)->margin(1)->generate(url('/qr/'.$aset->id.'/scan')) !!}
                </div>
                <p class="text-sm text-gray-500 mb-3">Scan untuk melihat info publik.</p>
                <a href="{{ route('qr.download', $aset->id) }}" target="_blank"
                   class="btn-b-sm bg-indigo-50 border-indigo-200 text-indigo-700 hover:bg-indigo-100 hover:border-indigo-300 w-full justify-center">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm14 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                    </svg>
                    Download QR
                </a>
            </div>

            <!-- Kepemilikan Aset -->
            <div class="bg-white rounded-lg shadow p-6">
                <h4 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Kepemilikan Aset</h4>
                <div class="space-y-3">
                    <div>
                        <label class="text-sm font-medium text-gray-500">Status Kepemilikan</label>
                        <p class="mt-1">
                            @if($aset->isMilikPribadi())
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">
                                    Milik Pribadi (Titipan)
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                                    Milik Gereja
                                </span>
                            @endif
                        </p>
                    </div>
                    @if($aset->isMilikPribadi())
                        <div>
                            <label class="text-sm font-medium text-gray-500">Nama Pemilik</label>
                            <p class="mt-1 text-gray-900 font-medium">{{ $aset->nama_pemilik_tampil }}</p>
                        </div>
                        @if($aset->pemilik)
                            <div>
                                <label class="text-sm font-medium text-gray-500">Akun Pelita</label>
                                <p class="mt-1 text-xs text-indigo-700 font-medium">{{ $aset->pemilik->name }} ({{ $aset->pemilik->email }})</p>
                            </div>
                        @else
                            <p class="text-xs text-amber-700 bg-amber-50 p-2 rounded border border-amber-200">
                                Pemilik tidak memiliki akun login — izin transaksi dicatat melalui konfirmasi offline (WA).
                            </p>
                        @endif
                        @if($aset->kontak_pemilik)
                            <div>
                                <label class="text-sm font-medium text-gray-500">Kontak / WA</label>
                                <p class="mt-1 text-gray-900">{{ $aset->kontak_pemilik }}</p>
                            </div>
                        @endif
                    @endif
                </div>
            </div>

            <!-- Pengelola -->
            <div class="bg-white rounded-lg shadow p-6">
                <h4 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Pengelola Aset</h4>
                <div class="space-y-3">
                    <div>
                        <label class="text-sm font-medium text-gray-500">Nama</label>
                        <p class="mt-1 text-gray-900 font-medium">{{ $aset->pengelola->nama_pengelola }}</p>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-500">Jabatan</label>
                        <p class="mt-1 text-gray-900">{{ $aset->pengelola->jabatan }}</p>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-500">Departemen</label>
                        <p class="mt-1 text-gray-900">{{ $aset->pengelola->departemen }}</p>
                    </div>
                    @if($aset->pengelola->kontak)
                        <div>
                            <label class="text-sm font-medium text-gray-500">Kontak</label>
                            <p class="mt-1 text-gray-900">{{ $aset->pengelola->kontak }}</p>
                        </div>
                    @endif
                    @if($aset->pengelola->email)
                        <div>
                            <label class="text-sm font-medium text-gray-500">Email</label>
                            <p class="mt-1 text-gray-900">{{ $aset->pengelola->email }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Unit per Barang (QR per unit) -->
    @php
        $canEditUnit = auth()->user()?->hasPermission('data-aset.edit');
        $unitIdsOnPage = $units->pluck('id')->map(fn ($id) => (string) $id)->values()->all();
    @endphp
    <div id="unit-per-barang" class="mt-6 bg-white rounded-lg shadow p-6" x-data="{ selected: [] }">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-4 border-b pb-3">
            <div>
                <h4 class="text-lg font-semibold text-gray-800">Unit per Barang</h4>
                <p class="text-sm text-gray-500">Setiap unit memiliki kode &amp; QR code sendiri. Total: <span class="font-semibold text-gray-800">{{ $units->total() }}</span> unit.</p>
                <div class="flex flex-wrap gap-2 mt-2">
                    @foreach(\App\Models\DataAsetUnit::STATUS_LABELS as $statusKey => $statusLabel)
                        @if(($unitStatusSummary[$statusKey] ?? 0) > 0)
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ \App\Models\DataAsetUnit::STATUS_COLORS[$statusKey] }}">
                                {{ $statusLabel }}: {{ $unitStatusSummary[$statusKey] }}
                            </span>
                        @endif
                    @endforeach
                </div>
            </div>
            @if($units->total() > 0)
                <div class="flex flex-wrap gap-2">
                    <button type="submit" form="form-print-unit" class="btn-b-sm" x-bind:disabled="selected.length === 0" x-bind:class="selected.length === 0 ? 'opacity-50 cursor-not-allowed' : ''">
                        Cetak QR Terpilih (<span x-text="selected.length">0</span>)
                    </button>
                    <a href="{{ route('data-aset.units.print', $aset->id) }}" target="_blank" class="btn-a-sm">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                        </svg>
                        Cetak QR Semua Unit
                    </a>
                </div>
            @endif
        </div>

        @if($units->total() === 0)
            <p class="text-sm text-gray-500 text-center py-6">Belum ada unit. Unit dibuat otomatis sesuai jumlah barang.</p>
        @else
            <form id="form-print-unit" method="GET" action="{{ route('data-aset.units.print', $aset->id) }}" target="_blank">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-3 py-2 text-left">
                                    <input type="checkbox" class="rounded border-gray-300"
                                           x-on:change="selected = $event.target.checked ? @js($unitIdsOnPage) : []"
                                           x-bind:checked="selected.length === {{ count($unitIdsOnPage) }}">
                                </th>
                                <th class="px-3 py-2 text-left font-medium text-gray-500">No</th>
                                <th class="px-3 py-2 text-left font-medium text-gray-500">Kode Unit</th>
                                <th class="px-3 py-2 text-left font-medium text-gray-500">Status</th>
                                <th class="px-3 py-2 text-left font-medium text-gray-500">Kondisi</th>
                                <th class="px-3 py-2 text-left font-medium text-gray-500">Catatan</th>
                                <th class="px-3 py-2 text-right font-medium text-gray-500">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($units as $unit)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-3 py-2">
                                        <input type="checkbox" name="unit_ids[]" value="{{ $unit->id }}" x-model="selected" class="rounded border-gray-300">
                                    </td>
                                    <td class="px-3 py-2 text-gray-700">#{{ $unit->nomor_urut }}</td>
                                    <td class="px-3 py-2 font-mono text-gray-900">
                                        {{ $unit->kode_unit }}
                                        @if($unit->punya_foto_khusus)
                                            <span class="ml-1 inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-sky-100 text-sky-700" title="Unit ini punya foto khusus">foto</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $unit->status_color }}">{{ $unit->status_label }}</span>
                                    </td>
                                    <td class="px-3 py-2 text-gray-700">{{ $unit->kondisi?->nama_kondisi ?? '-' }}</td>
                                    <td class="px-3 py-2 text-gray-600 max-w-xs truncate" title="{{ $unit->catatan_khusus }}">{{ $unit->catatan_khusus ?? '-' }}</td>
                                    <td class="px-3 py-2 text-right whitespace-nowrap">
                                        <a href="{{ route('qr.unit.scan', $unit->kode_unit) }}" target="_blank" class="text-indigo-600 hover:text-indigo-800 font-medium">Lihat QR</a>
                                        @if($canEditUnit)
                                            <span class="text-gray-300 mx-1">|</span>
                                            <a href="{{ route('data-aset.units.edit', [$aset->id, $unit->id]) }}" data-navigate class="text-blue-600 hover:text-blue-800 font-medium">Edit</a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </form>

            <div class="mt-4">
                {{ $units->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

