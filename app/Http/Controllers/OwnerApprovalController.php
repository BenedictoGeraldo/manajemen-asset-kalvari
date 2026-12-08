<?php

namespace App\Http\Controllers;

use App\Models\TransaksiOwnerApproval;
use App\Services\OwnerApprovalService;
use Illuminate\Http\Request;

class OwnerApprovalController extends Controller
{
    public function __construct(private OwnerApprovalService $ownerApprovalService)
    {
    }

    /**
     * Daftar permintaan izin pemilik aset pribadi.
     * - User biasa / pemilik: melihat permintaan izin atas aset miliknya.
     * - Super Admin: melihat semua permintaan izin pemilik (termasuk yang perlu konfirmasi offline).
     */
    public function index(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = auth()->user();
        $statusFilter = $request->input('status', 'pending');

        $query = TransaksiOwnerApproval::with([
            'aset:id,kode_aset,nama_aset,lokasi_id,status_kepemilikan',
            'aset.lokasi:id,nama_lokasi',
            'approvable',
            'pemilikUser:id,name',
            'approver:id,name',
        ])->orderByDesc('created_at');

        if (!$user->canAccessAllDepartments()) {
            $query->where('pemilik_user_id', $user->id);
        }

        if (in_array($statusFilter, [
            TransaksiOwnerApproval::STATUS_PENDING,
            TransaksiOwnerApproval::STATUS_APPROVED,
            TransaksiOwnerApproval::STATUS_REJECTED,
        ], true)) {
            $query->where('status', $statusFilter);
        }

        $approvals = $query->paginate(15)->withQueryString();

        $pendingCount = $user->canAccessAllDepartments()
            ? TransaksiOwnerApproval::where('status', TransaksiOwnerApproval::STATUS_PENDING)->count()
            : $this->ownerApprovalService->countPendingForUser($user);

        return view('persetujuan-pemilik.index', compact('approvals', 'statusFilter', 'pendingCount'));
    }

    public function approve(Request $request, TransaksiOwnerApproval $approval)
    {
        $validated = $request->validate([
            'catatan' => ['nullable', 'string', 'max:1000'],
            'bukti_izin' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:3072'],
        ]);

        try {
            $this->ownerApprovalService->approve(
                $approval,
                auth()->user(),
                $validated['catatan'] ?? null,
                $request->file('bukti_izin')
            );

            return back()->with('success', 'Izin pemilik (Tahap 1) berhasil disetujui. Transaksi kini siap disetujui Admin (Tahap 2).');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function reject(Request $request, TransaksiOwnerApproval $approval)
    {
        $validated = $request->validate([
            'alasan' => ['required', 'string', 'max:1000'],
        ], [
            'alasan.required' => 'Alasan penolakan wajib diisi.',
        ]);

        try {
            $this->ownerApprovalService->reject(
                $approval,
                auth()->user(),
                $validated['alasan']
            );

            return back()->with('success', 'Permintaan ditolak oleh pemilik dan transaksi induk otomatis dibatalkan/ditolak.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
