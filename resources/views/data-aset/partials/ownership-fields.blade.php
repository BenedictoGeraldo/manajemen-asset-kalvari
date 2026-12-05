@php
    $currentKepemilikan = old('status_kepemilikan', $aset->status_kepemilikan ?? \App\Models\DataAsetKolektif::KEPEMILIKAN_GEREJA);
    $currentPemilikUserId = (string) old('pemilik_user_id', $aset->pemilik_user_id ?? '');
    $currentNamaPemilik = old('nama_pemilik', $aset->nama_pemilik ?? '');
    $currentKontakPemilik = old('kontak_pemilik', $aset->kontak_pemilik ?? '');
    $userNameMap = $users->pluck('name', 'id')->toArray();
@endphp

<!-- Status Kepemilikan -->
<div class="bg-white rounded-lg shadow p-6"
     x-data="{
         kepemilikan: @js($currentKepemilikan),
         pemilikUserId: @js($currentPemilikUserId),
         namaPemilik: @js($currentNamaPemilik),
         userNames: @js($userNameMap),
         onUserChange() {
             if (this.pemilikUserId && this.userNames[this.pemilikUserId]) {
                 this.namaPemilik = this.userNames[this.pemilikUserId];
             }
         }
     }">
    <h4 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Status Kepemilikan Aset</h4>

    <div class="space-y-4">
        <div>
            <label for="status_kepemilikan" class="block text-sm font-medium text-gray-700 mb-1">
                Kepemilikan <span class="text-red-500">*</span>
            </label>
            <select name="status_kepemilikan" id="status_kepemilikan" x-model="kepemilikan"
                    class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent border-gray-300">
                <option value="milik_gereja" @selected($currentKepemilikan === 'milik_gereja')>Milik Gereja (Inventaris Paroki)</option>
                <option value="milik_pribadi" @selected($currentKepemilikan === 'milik_pribadi')>Milik Pribadi / Titipan (Pinjaman ke Gereja)</option>
            </select>
            <p class="mt-1 text-xs text-gray-500">
                Jika <strong>Milik Pribadi / Titipan</strong>, setiap transaksi (Peminjaman, Mutasi, Pemeliharaan) otomatis memerlukan <strong>Izin Pemilik (Tahap 1)</strong> sebelum disetujui Admin (Tahap 2), dan aset tidak dapat dimusnahkan.
            </p>
            @error('status_kepemilikan')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div x-show="kepemilikan === 'milik_pribadi'" x-cloak class="p-4 bg-amber-50 border border-amber-200 rounded-lg space-y-4">
            <div class="text-xs text-amber-800">
                <strong>Informasi Pemilik:</strong> Pilih akun user jika pemilik memiliki akses login Pelita, atau kosongkan akun dan isi Nama + No. WA jika pemilik adalah umat/pihak luar tanpa akun (konfirmasi izin dilakukan offline via WA).
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label for="pemilik_user_id" class="block text-sm font-medium text-gray-700 mb-1">
                        Akun Pemilik (Opsional)
                    </label>
                    <select name="pemilik_user_id" id="pemilik_user_id" x-model="pemilikUserId" @change="onUserChange()"
                            class="w-full px-3 py-2 border rounded-lg bg-white focus:ring-2 focus:ring-blue-500 {{ $errors->has('pemilik_user_id') ? 'border-red-500' : 'border-gray-300' }}">
                        <option value="" @selected($currentPemilikUserId === '')>-- Tidak punya akun (Konfirmasi Offline/WA) --</option>
                        @foreach($users as $u)
                            <option value="{{ $u->id }}" @selected($currentPemilikUserId === (string) $u->id)>{{ $u->name }} ({{ $u->email }})</option>
                        @endforeach
                    </select>
                    @error('pemilik_user_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="nama_pemilik" class="block text-sm font-medium text-gray-700 mb-1">
                        Nama Pemilik <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="nama_pemilik" id="nama_pemilik" x-model="namaPemilik"
                           :required="kepemilikan === 'milik_pribadi' && !pemilikUserId"
                           placeholder="Contoh: Bpk. Budi Santoso"
                           class="w-full px-3 py-2 border rounded-lg bg-white focus:ring-2 focus:ring-blue-500 {{ $errors->has('nama_pemilik') ? 'border-red-500' : 'border-gray-300' }}">
                    @error('nama_pemilik')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="kontak_pemilik" class="block text-sm font-medium text-gray-700 mb-1">
                        Kontak / No. WA Pemilik
                    </label>
                    <input type="text" name="kontak_pemilik" id="kontak_pemilik" value="{{ $currentKontakPemilik }}"
                           placeholder="Contoh: 0812-3456-7890"
                           class="w-full px-3 py-2 border rounded-lg bg-white focus:ring-2 focus:ring-blue-500 {{ $errors->has('kontak_pemilik') ? 'border-red-500' : 'border-gray-300' }}">
                    @error('kontak_pemilik')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>
    </div>
</div>
