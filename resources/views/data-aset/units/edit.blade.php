@extends('layouts.main')

@section('title', 'Edit Unit - ' . $unit->kode_unit)
@section('page-title', 'Edit Unit Aset')

@section('content')
<div class="p-6">
    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
        <div>
            <h3 class="text-2xl font-bold text-gray-800">Edit Unit #{{ $unit->nomor_urut }}</h3>
            <p class="text-sm text-gray-600 mt-1">{{ $aset->nama_aset }} &middot; <span class="font-mono">{{ $unit->kode_unit }}</span></p>
        </div>
        <a href="{{ route('data-aset.show', $aset->id) }}" data-navigate class="btn-c-sm">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Kembali
        </a>
    </div>

    @if($errors->any())
        <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
            <ul class="list-disc list-inside text-sm">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Form -->
        <form action="{{ route('data-aset.units.update', [$aset->id, $unit->id]) }}" method="POST" enctype="multipart/form-data"
              class="lg:col-span-2 bg-white rounded-lg shadow p-6 space-y-5"
              x-data="{ removeImage: {{ old('hapus_gambar_unit') ? 'true' : 'false' }} }">
            @csrf
            @method('PUT')

            <div>
                <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Status Unit <span class="text-red-500">*</span></label>
                <select id="status" name="status" required class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                    @foreach($statuses as $value => $label)
                        <option value="{{ $value }}" @selected(old('status', $unit->status) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <p class="text-xs text-gray-500 mt-1">Unit berstatus <em>Dipinjam</em> / <em>Dalam Perbaikan</em> tidak akan terhapus otomatis saat jumlah barang dikurangi.</p>
            </div>

            <div>
                <label for="kondisi_id" class="block text-sm font-medium text-gray-700 mb-1">Kondisi Unit</label>
                <select id="kondisi_id" name="kondisi_id" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                    <option value="">- Tidak ditentukan -</option>
                    @foreach($kondisis as $kondisi)
                        <option value="{{ $kondisi->id }}" @selected((string) old('kondisi_id', $unit->kondisi_id) === (string) $kondisi->id)>{{ $kondisi->nama_kondisi }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="catatan_khusus" class="block text-sm font-medium text-gray-700 mb-1">Catatan Khusus</label>
                <textarea id="catatan_khusus" name="catatan_khusus" rows="3" maxlength="1000"
                          class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                          placeholder="Contoh: Ada goresan di sandaran kiri">{{ old('catatan_khusus', $unit->catatan_khusus) }}</textarea>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Foto Khusus Unit</label>
                @if($unit->has_custom_gambar)
                    <label class="inline-flex items-center gap-2 text-sm text-gray-700 mb-2">
                        <input type="checkbox" name="hapus_gambar_unit" value="1" x-model="removeImage" class="rounded border-gray-300">
                        Hapus foto khusus (kembali pakai foto aset)
                    </label>
                @endif
                <input type="file" name="gambar_unit" accept="image/jpeg,image/png,image/webp"
                       class="block w-full text-sm text-gray-700 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                <p class="text-xs text-gray-500 mt-1">Opsional. JPG/PNG/WEBP, maks 2 MB. Jika kosong, unit memakai foto aset induk.</p>
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t">
                <a href="{{ route('data-aset.show', $aset->id) }}" data-navigate class="btn-c-outline">Batal</a>
                <button type="submit" class="btn-a">Simpan Perubahan</button>
            </div>
        </form>

        <!-- Preview -->
        <div class="bg-white rounded-lg shadow p-6 text-center space-y-4">
            <h4 class="text-lg font-semibold text-gray-800 border-b pb-2 text-left">QR Code Unit</h4>
            <div class="inline-block p-2 bg-white border border-gray-200 rounded-xl shadow-sm">
                {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(160)->margin(1)->generate(route('qr.unit.scan', $unit->kode_unit)) !!}
            </div>
            <p class="font-mono text-sm text-gray-700">{{ $unit->kode_unit }}</p>
            <a href="{{ route('qr.unit.scan', $unit->kode_unit) }}" target="_blank" class="text-sm text-indigo-600 hover:text-indigo-800 font-medium">Buka halaman scan &rarr;</a>

            @if($unit->gambar)
                <div class="pt-4 border-t text-left">
                    <p class="text-sm font-medium text-gray-500 mb-2">
                        Foto saat ini {{ $unit->has_custom_gambar ? '(khusus unit)' : '(dari aset induk)' }}
                    </p>
                    <img src="{{ $unit->gambar }}" alt="Foto {{ $unit->kode_unit }}" class="max-h-48 w-auto mx-auto rounded border border-gray-200">
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
