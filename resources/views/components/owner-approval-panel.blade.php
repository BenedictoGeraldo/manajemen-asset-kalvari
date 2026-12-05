@props(['transaction'])

@if($transaction->needsOwnerApproval())
@php
    $ownerService = app(\App\Services\OwnerApprovalService::class);
    $currentUser = auth()->user();
    $hasPending = $transaction->hasPendingOwnerApproval();
    $hasRejected = $transaction->hasRejectedOwnerApproval();
    $stage1Done = $transaction->isOwnerApprovalComplete();
    $approvals = $transaction->ownerApprovals;
@endphp

<div class="bg-white rounded-lg shadow border border-amber-200 p-6 mb-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 pb-4 border-b border-gray-100">
        <div>
            <h4 class="text-base font-semibold text-gray-900 flex items-center gap-2">
                <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-amber-100 text-amber-700 text-xs font-bold">!</span>
                Persetujuan 2 Tahap (Aset Milik Pribadi / Titipan)
            </h4>
            <p class="text-xs text-gray-500 mt-1">
                Transaksi ini melibatkan aset milik pribadi. Persetujuan Admin (Tahap 2) hanya terbuka setelah seluruh pemilik menyetujui (Tahap 1).
            </p>
        </div>

        <!-- Stepper Ringkas -->
        <div class="flex items-center gap-2 text-xs font-semibold">
            <span class="px-2.5 py-1 rounded-full {{ $hasRejected ? 'bg-red-100 text-red-700' : ($stage1Done ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800') }}">
                1. Izin Pemilik: {{ $hasRejected ? 'Ditolak' : ($stage1Done ? 'Selesai' : 'Menunggu') }}
            </span>
            <span class="text-gray-400">&rarr;</span>
            <span class="px-2.5 py-1 rounded-full {{ $stage1Done ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-500' }}">
                2. Persetujuan Admin: {{ $stage1Done ? 'Terbuka' : 'Terkunci' }}
            </span>
        </div>
    </div>

    <div class="divide-y divide-gray-100 mt-3">
        @foreach($approvals as $approval)
            @php
                $access = $currentUser ? $ownerService->canActorProcess($approval, $currentUser) : ['allowed' => false, 'offline' => false];
            @endphp
            <div class="py-4 flex flex-col gap-3" x-data="{ mode: null }">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-semibold text-sm text-gray-900">{{ $approval->aset?->nama_aset ?? 'Aset #' . $approval->data_aset_kolektif_id }}</span>
                            @if($approval->aset?->kode_aset)
                                <span class="font-mono text-xs text-gray-500">({{ $approval->aset->kode_aset }})</span>
                            @endif
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $approval->status_color }}">
                                {{ $approval->status_label }}
                            </span>
                            @if($approval->is_offline_confirmation && !$approval->isPending())
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-sky-100 text-sky-800">
                                    Konfirmasi Offline / WA
                                </span>
                            @endif
                        </div>
                        <p class="text-xs text-gray-600 mt-1">
                            Pemilik: <strong class="text-gray-800">{{ $approval->nama_pemilik ?? '-' }}</strong>
                            @if($approval->kontak_pemilik)
                                &middot; Kontak/WA: <span class="font-medium text-gray-800">{{ $approval->kontak_pemilik }}</span>
                            @endif
                            @if(!$approval->pemilik_user_id)
                                &middot; <span class="text-amber-700">(Tanpa akun login — konfirmasi via WA/offline)</span>
                            @endif
                        </p>
                        @if(!$approval->isPending())
                            <p class="text-xs text-gray-500 mt-1">
                                Diproses oleh <strong>{{ $approval->approver?->name ?? '-' }}</strong>
                                pada {{ optional($approval->approved_at)->format('d/m/Y H:i') }}
                                @if($approval->catatan)
                                    &mdash; Catatan: <em>"{{ $approval->catatan }}"</em>
                                @endif
                                @if($approval->bukti_izin_path)
                                    &middot; <a href="{{ \Illuminate\Support\Facades\Storage::url($approval->bukti_izin_path) }}" target="_blank" class="text-indigo-600 hover:underline font-medium">Lihat Bukti Izin</a>
                                @endif
                            </p>
                        @endif
                    </div>

                    @if($approval->isPending() && $access['allowed'])
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button" @click="mode = mode === 'approve' ? null : 'approve'"
                                    class="btn-export-sm text-xs">
                                {{ $access['offline'] ? 'Catat Izin Offline (WA)' : 'Setujui Izin' }}
                            </button>
                            <button type="button" @click="mode = mode === 'reject' ? null : 'reject'"
                                    class="btn-danger-sm text-xs">
                                Tolak
                            </button>
                        </div>
                    @endif
                </div>

                @if($approval->isPending() && $access['allowed'])
                    <!-- Form Setujui -->
                    <form x-show="mode === 'approve'" x-cloak
                          action="{{ route('persetujuan-pemilik.approve', $approval->id) }}"
                          method="POST" enctype="multipart/form-data"
                          class="p-4 bg-green-50 border border-green-200 rounded-lg space-y-3">
                        @csrf
                        <p class="text-xs font-semibold text-green-900">
                            {{ $access['offline'] ? 'Catat Konfirmasi Izin Pemilik (Offline / WhatsApp)' : 'Konfirmasi Persetujuan Pemilik Aset' }}
                        </p>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">
                                Catatan {{ $access['offline'] ? '(Wajib diisi)' : '(Opsional)' }}
                            </label>
                            <input type="text" name="catatan" {{ $access['offline'] ? 'required' : '' }}
                                   placeholder="{{ $access['offline'] ? 'Contoh: Sudah dikonfirmasi via WA dengan pemilik tgl ' . date('d/m/Y') : 'Catatan persetujuan (opsional)' }}"
                                   class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg bg-white">
                        </div>
                        @if($access['offline'])
                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">Bukti Izin (Screenshot WA / PDF, Opsional, maks 3 MB)</label>
                                <input type="file" name="bukti_izin" accept=".jpg,.jpeg,.png,.webp,.pdf"
                                       class="block w-full text-xs text-gray-700 file:mr-2 file:py-1.5 file:px-3 file:rounded file:border-0 file:bg-green-100 file:text-green-800">
                            </div>
                        @endif
                        <div class="flex justify-end gap-2">
                            <button type="button" @click="mode = null" class="btn-c-outline text-xs">Batal</button>
                            <button type="submit" class="btn-export-sm text-xs">Konfirmasi Setujui</button>
                        </div>
                    </form>

                    <!-- Form Tolak -->
                    <form x-show="mode === 'reject'" x-cloak
                          action="{{ route('persetujuan-pemilik.reject', $approval->id) }}"
                          method="POST"
                          class="p-4 bg-red-50 border border-red-200 rounded-lg space-y-3">
                        @csrf
                        <p class="text-xs font-semibold text-red-900">Tolak Permintaan (Transaksi Induk Akan Otomatis Ditolak)</p>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">Alasan Penolakan <span class="text-red-500">*</span></label>
                            <input type="text" name="alasan" required placeholder="Contoh: Barang sedang dipakai pemilik akhir pekan ini"
                                   class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg bg-white">
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" @click="mode = null" class="btn-c-outline text-xs">Batal</button>
                            <button type="submit" class="btn-danger-sm text-xs">Konfirmasi Tolak</button>
                        </div>
                    </form>
                @endif
            </div>
        @endforeach
    </div>
</div>
@endif
