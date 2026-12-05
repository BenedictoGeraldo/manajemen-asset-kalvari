<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesAsetDepartment;
use App\Models\DataAsetKolektif;
use App\Models\DataAsetUnit;
use App\Models\MasterKondisi;
use App\Services\DataAsetService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

/**
 * Kelola unit per barang dari aset kolektif (status, kondisi, foto, cetak QR per unit).
 */
class DataAsetUnitController extends Controller
{
    use AuthorizesAsetDepartment;

    public function __construct(private DataAsetService $dataAsetService)
    {
    }

    /**
     * Halaman cetak label QR per unit.
     * Tanpa parameter `unit_ids[]` -> cetak semua unit aset ini.
     */
    public function print(Request $request, string $dataAset)
    {
        $aset = $this->findAuthorizedAset((int) $dataAset);

        if ((int) $aset->jumlah_barang > 0 && !$aset->units()->exists()) {
            $this->dataAsetService->syncUnits($aset);
        }

        $validated = $request->validate([
            'unit_ids' => ['nullable', 'array'],
            'unit_ids.*' => ['integer'],
        ]);

        $query = $aset->units()
            ->select(['id', 'data_aset_kolektif_id', 'kode_unit', 'nomor_urut', 'status'])
            ->orderBy('nomor_urut');

        if (!empty($validated['unit_ids'])) {
            $query->whereIn('id', $validated['unit_ids']);
        }

        $units = $query->get();
        $totalUnit = $aset->units()->count();

        return view('data-aset.units.print', compact('aset', 'units', 'totalUnit'));
    }

    public function edit(string $dataAset, string $unit)
    {
        $aset = $this->findAuthorizedAset((int) $dataAset);
        $unit = $this->findUnit($aset, (int) $unit);
        $unit->setRelation('aset', $aset);

        $kondisis = MasterKondisi::orderBy('nama_kondisi')->get(['id', 'nama_kondisi']);
        $statuses = DataAsetUnit::STATUS_LABELS;

        return view('data-aset.units.edit', compact('aset', 'unit', 'kondisis', 'statuses'));
    }

    public function update(Request $request, string $dataAset, string $unit)
    {
        $aset = $this->findAuthorizedAset((int) $dataAset);
        $unit = $this->findUnit($aset, (int) $unit);

        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(DataAsetUnit::STATUS_LABELS))],
            'kondisi_id' => ['nullable', 'integer', 'exists:master_kondisi,id'],
            'catatan_khusus' => ['nullable', 'string', 'max:1000'],
            'gambar_unit' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_gambar_unit' => ['nullable', 'boolean'],
        ]);

        $data = [
            'status' => $validated['status'],
            'kondisi_id' => $validated['kondisi_id'] ?? null,
            'catatan_khusus' => $validated['catatan_khusus'] ?? null,
        ];

        if ($request->boolean('hapus_gambar_unit')) {
            $data['gambar_unit_base64'] = null;
        }

        if ($request->hasFile('gambar_unit')) {
            $data['gambar_unit_base64'] = $this->convertImageToBase64($request->file('gambar_unit'));
        }

        $this->dataAsetService->updateUnit($unit->id, $data);

        return redirect()->route('data-aset.show', $aset->id)
            ->with('success', "Unit {$unit->kode_unit} berhasil diperbarui!");
    }

    private function findAuthorizedAset(int $id): DataAsetKolektif
    {
        $aset = DataAsetKolektif::query()
            ->select(['id', 'nama_aset', 'kode_aset', 'department_id', 'lokasi_id', 'kategori_id', 'kondisi_id', 'jumlah_barang', 'gambar_aset_base64'])
            ->with(['lokasi', 'kategori'])
            ->findOrFail($id);

        /** @var \App\Models\User|null $user */
        $user = auth()->user();
        if ($user && $user->isAdminDivisi() && !$this->canAccessDepartmentId($user, (int) $aset->department_id)) {
            abort(403, 'Anda tidak memiliki akses ke aset ini.');
        }

        return $aset;
    }

    private function findUnit(DataAsetKolektif $aset, int $unitId): DataAsetUnit
    {
        return DataAsetUnit::with('kondisi')
            ->where('data_aset_kolektif_id', $aset->id)
            ->findOrFail($unitId);
    }

    private function convertImageToBase64(UploadedFile $file): string
    {
        $mimeType = $file->getMimeType() ?: 'image/jpeg';
        $encoded = base64_encode(file_get_contents($file->getRealPath()));

        return "data:{$mimeType};base64,{$encoded}";
    }
}
