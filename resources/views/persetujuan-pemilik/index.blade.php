@extends('layouts.main')

@section('title', 'Persetujuan Pemilik Aset')
@section('page-title', 'Persetujuan Pemilik Aset')

@section('content')
<div class="p-6">
    <x-session-alerts />

    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div>
            <h3 class="text-lg font-semibold text-gray-800">Persetujuan Pemilik Aset Pribadi (Tahap 1)</h3>
            <p class="text-sm text-gray-600 mt-1">
                Daftar transaksi Peminjaman, Mutasi, dan Pemeliharaan atas aset milik pribadi / titipan yang memerlukan izin pemilik.
            </p>
        </div>

        <div class="inline-flex rounded-lg bg-white border border-gray-200 p-1 shadow-sm self-start">
            @php
                $tabs = [
                    'pending' => 'Menunggu (' . $pendingCount . ')',
                    'approved' => 'Disetujui',
                    'rejected' => 'Ditolak',
                    'all' => 'Semua',
                ];
            @endphp
            @foreach($tabs as $key => $label)
                <a href="{{ route('persetujuan-pemilik.index', ['status' => $key]) }}"
                   class="px-3.5 py-1.5 rounded-md text-sm font-medium transition-colors {{ $statusFilter === $key ? 'bg-blue-600 !text-white shadow-sm' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-50' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    @php
        $ownerService = app(\App\Services\OwnerApprovalService::class);
        $currentUser = auth()->user();
    @endphp

    @if($approvals->isEmpty())
        <div class="bg-white rounded-lg shadow border border-gray-200 p-12 text-center">
            <div class="mx-auto w-12 h-12 rounded-full bg-gray-100 text-gray-400 flex items-center justify-center mb-3">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <h4 class="text-base font-semibold text-gray-700">Belum ada permintaan izin pemilik</h4>
            <p class="text-sm text-gray-500 mt-1 max-w-md mx-auto">
                Permintaan akan muncul otomatis di sini ketika ada pengajuan Peminjaman, Mutasi, atau Pemeliharaan atas aset berstatus <strong>Milik Pribadi / Titipan</strong>.
            </p>
        </div>
    @else
        <div class="space-y-4">
            @foreach($approvals as $approval)
                @php
                    $access = $ownerService->canActorProcess($approval, $currentUser);
                @endphp
                <div class="bg-white rounded-lg shadow border border-gray-200 p-5" x-data="{ mode: null }">
                    <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4">
                        <div class="space-y-1.5">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-100">
                                    {{ $approval->jenis_transaksi_label }}
                                </span>
                                <span class="font-mono text-sm font-bold text-gray-900">{{ $approval->nomor_transaksi }}</span>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $approval->status_color }}">
                                    {{ $approval->status_label }}
                                </span>
                                @if($approval->is_offline_confirmation && !$approval->isPending())
                                    <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-sky-100 text-sky-800">Offline / WA</span>
                                @endif
                            </div>

                            <p class="text-sm text-gray-800">
                                Aset: <strong>{{ $approval->aset?->nama_aset ?? '-' }}</strong>
                                @if($approval->aset?->kode_aset)
                                    <span class="font-mono text-xs text-gray-500">({{ $approval->aset->kode_aset }})</span>
                                @endif
                                @if($approval->aset?->lokasi)
                                    &middot; Lokasi: {{ $approval->aset->lokasi->nama_lokasi }}
                                @endif
                            </p>

                            <p class="text-xs text-gray-600">
                                Pemilik: <strong class="text-gray-800">{{ $approval->nama_pemilik ?? '-' }}</strong>
                                @if($approval->kontak_pemilik)
                                    &middot; WA/HP: {{ $approval->kontak_pemilik }}
                                @endif
                                &middot; Diajukan: {{ $approval->created_at?->format('d/m/Y H:i') }}
                            </p>

                            @php $trx = $approval->approvable; @endphp
                            @if($trx instanceof \App\Models\TransaksiPeminjaman)
                                <p class="text-xs text-gray-700 bg-gray-50 px-3 py-1.5 rounded border border-gray-100">
                                    Peminjam: <strong>{{ $trx->nama_peminjam }}</strong>
                                    @if($trx->unit_peminjam) ({{ $trx->unit_peminjam }}) @endif
                                    @if($trx->keperluan) &middot; Keperluan: {{ $trx->keperluan }} @endif
                                    @if($trx->tanggal_rencana_kembali) &middot; Rencana kembali: {{ $trx->tanggal_rencana_kembali->format('d/m/Y') }} @endif
                                </p>
                            @elseif($trx instanceof \App\Models\TransaksiMutasiAset)
                                <p class="text-xs text-gray-700 bg-gray-50 px-3 py-1.5 rounded border border-gray-100">
                                    Mutasi aset @if($trx->nama_pengaju) oleh <strong>{{ $trx->nama_pengaju }}</strong> @endif
                                    @if($trx->alasan) &middot; Alasan: {{ $trx->alasan }} @endif
                                </p>
                            @elseif($trx instanceof \App\Models\TransaksiPemeliharaan)
                                <p class="text-xs text-gray-700 bg-gray-50 px-3 py-1.5 rounded border border-gray-100">
                                    Pemeliharaan ({{ $trx->jenis_pemeliharaan ?? '-' }})
                                    @if($trx->keluhan) &middot; Keluhan: {{ $trx->keluhan }} @endif
                                </p>
                            @endif

                            @if(!$approval->isPending())
                                <p class="text-xs text-gray-500 pt-1">
                                    Diproses oleh <strong>{{ $approval->approver?->name ?? '-' }}</strong> ({{ optional($approval->approved_at)->format('d/m/Y H:i') }})
                                    @if($approval->catatan)
                                        &mdash; <em>"{{ $approval->catatan }}"</em>
                                    @endif
                                    @if($approval->bukti_izin_path)
                                        &middot; <a href="{{ \Illuminate\Support\Facades\Storage::url($approval->bukti_izin_path) }}" target="_blank" class="text-blue-600 hover:underline font-medium">Lihat Bukti</a>
                                    @endif
                                </p>
                            @endif
                        </div>

                        @php
                            $viewPerm = match ($approval->approvable_type) {
                                \App\Models\TransaksiPeminjaman::class => 'transaksi.peminjaman.view',
                                \App\Models\TransaksiMutasiAset::class => 'transaksi.mutasi_aset.view',
                                \App\Models\TransaksiPemeliharaan::class => 'transaksi.pemeliharaan.view',
                                default => null,
                            };
                            $canOpenDetail = $approval->detail_url && ($currentUser->is_super_admin || ($viewPerm && $currentUser->hasPermission($viewPerm)));
                        @endphp
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            @if($canOpenDetail)
                                <a href="{{ $approval->detail_url }}" class="btn-c-sm text-xs">Lihat Transaksi</a>
                            @endif
                            @if($approval->isPending() && $access['allowed'])
                                <button type="button" @click="mode = mode === 'approve' ? null : 'approve'" class="btn-export-sm text-xs">
                                    {{ $access['offline'] ? 'Catat Izin Offline' : 'Setujui' }}
                                </button>
                                <button type="button" @click="mode = mode === 'reject' ? null : 'reject'" class="btn-danger-sm text-xs">
                                    Tolak
                                </button>
                            @endif
                        </div>
                    </div>

                    @if($approval->isPending() && $access['allowed'])
                        <form x-show="mode === 'approve'" x-cloak
                              action="{{ route('persetujuan-pemilik.approve', $approval->id) }}"
                              method="POST" enctype="multipart/form-data"
                              class="mt-4 p-4 bg-green-50 border border-green-200 rounded-lg space-y-3">
                            @csrf
                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">
                                    Catatan {{ $access['offline'] ? '(Wajib diisi untuk konfirmasi offline)' : '(Opsional)' }}
                                </label>
                                <input type="text" name="catatan" {{ $access['offline'] ? 'required' : '' }}
                                       placeholder="Catatan izin dari pemilik..."
                                       class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg bg-white">
                            </div>
                            @if($access['offline'])
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Bukti Izin (Screenshot WA / PDF, Opsional)</label>
                                    <input type="file" name="bukti_izin" accept=".jpg,.jpeg,.png,.webp,.pdf"
                                           class="block w-full text-xs text-gray-700">
                                </div>
                            @endif
                            <div class="flex justify-end gap-2">
                                <button type="button" @click="mode = null" class="btn-c-outline text-xs">Batal</button>
                                <button type="submit" class="btn-export-sm text-xs">Konfirmasi Setujui</button>
                            </div>
                        </form>

                        <form x-show="mode === 'reject'" x-cloak
                              action="{{ route('persetujuan-pemilik.reject', $approval->id) }}"
                              method="POST"
                              class="mt-4 p-4 bg-red-50 border border-red-200 rounded-lg space-y-3">
                            @csrf
                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">Alasan Penolakan <span class="text-red-500">*</span></label>
                                <input type="text" name="alasan" required placeholder="Tuliskan alasan penolakan..."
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

        <div class="mt-4">
            {{ $approvals->links() }}
        </div>
    @endif
</div>
@endsection
