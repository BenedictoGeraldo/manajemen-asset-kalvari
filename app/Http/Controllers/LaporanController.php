<?php

namespace App\Http\Controllers;

use App\Exports\LaporanDataAsetExport;
use App\Exports\LaporanPemusnahanExport;
use App\Exports\LaporanTransaksiPembelianExport;
use App\Exports\TransaksiMutasiAsetExport;
use App\Models\DataAsetKolektif;
use App\Models\TransaksiMutasiAset;
use App\Models\TransaksiPembelian;
use App\Models\TransaksiPemusnahan;
use App\Services\MasterDataService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class LaporanController extends Controller
{
    public function __construct(private MasterDataService $masterDataService)
    {
    }

    public function dataAset(Request $request)
    {
        $filters = [
            'search' => $request->input('search'),
            'kategori_id' => $request->input('kategori_id'),
            'lokasi_id' => $request->input('lokasi_id'),
            'kondisi_id' => $request->input('kondisi_id'),
            'status' => $request->input('status'),
        ];

        $allowedDepartmentIds = auth()->user()?->getAllowedDepartmentIds();
        $divisionScopeLabel = auth()->user()?->getDivisionScopeLabel();

        $laporanAset = $this->buildDataAsetQuery($filters, $allowedDepartmentIds)
            ->paginate(10)
            ->appends($request->query());

        $kategoris = $this->masterDataService->getActiveKategoris();
        $lokasis = $this->masterDataService->getActiveLokasis();
        $kondisis = $this->masterDataService->getActiveKondisis();

        return view('laporan.data-aset.index', compact(
            'laporanAset', 'filters', 'kategoris', 'lokasis', 'kondisis', 'divisionScopeLabel'
        ));
    }

    public function exportDataAset(Request $request, string $format)
    {
        $filters = [
            'search' => $request->input('search'),
            'kategori_id' => $request->input('kategori_id'),
            'lokasi_id' => $request->input('lokasi_id'),
            'kondisi_id' => $request->input('kondisi_id'),
            'status' => $request->input('status'),
        ];

        $allowedDepartmentIds = auth()->user()?->getAllowedDepartmentIds();
        $divisionScopeLabel = auth()->user()?->getDivisionScopeLabel();

        $laporanAset = $this->buildDataAsetQuery($filters, $allowedDepartmentIds)->get();

        $extension = $format === 'csv' ? 'csv' : 'xlsx';
        $writerType = $extension === 'csv'
            ? \Maatwebsite\Excel\Excel::CSV
            : \Maatwebsite\Excel\Excel::XLSX;
        $filename = $this->buildFilename('laporan-data-aset', $divisionScopeLabel, $extension);

        return Excel::download(new LaporanDataAsetExport($laporanAset, $divisionScopeLabel), $filename, $writerType);
    }

    public function mutasiAset(Request $request)
    {
        $filters = [
            'search' => $request->input('search'),
            'status' => $request->input('status'),
            'jenis' => $request->input('jenis'),
        ];

        $allowedDepartmentIds = auth()->user()?->getAllowedDepartmentIds();
        $divisionScopeLabel = auth()->user()?->getDivisionScopeLabel();

        $laporanMutasi = $this->buildMutasiAsetQuery($filters, $allowedDepartmentIds)
            ->paginate(10)
            ->appends($request->query());

        return view('laporan.mutasi-aset.index', compact('laporanMutasi', 'filters', 'divisionScopeLabel'));
    }

    public function exportMutasiAset(Request $request, string $format)
    {
        $filters = [
            'search' => $request->input('search'),
            'status' => $request->input('status'),
            'jenis' => $request->input('jenis'),
        ];

        $allowedDepartmentIds = auth()->user()?->getAllowedDepartmentIds();
        $divisionScopeLabel = auth()->user()?->getDivisionScopeLabel();

        $laporanMutasi = $this->buildMutasiAsetQuery($filters, $allowedDepartmentIds)->get();

        $extension = $format === 'csv' ? 'csv' : 'xlsx';
        $writerType = $extension === 'csv'
            ? \Maatwebsite\Excel\Excel::CSV
            : \Maatwebsite\Excel\Excel::XLSX;
        $filename = $this->buildFilename('laporan-mutasi-aset', $divisionScopeLabel, $extension);

        return Excel::download(new TransaksiMutasiAsetExport($laporanMutasi, $divisionScopeLabel), $filename, $writerType);
    }

    public function pembelian(Request $request)
    {
        $filters = [
            'search' => $request->input('search'),
            'status' => $request->input('status'),
        ];

        $allowedDepartmentIds = auth()->user()?->getAllowedDepartmentIds();
        $divisionScopeLabel = auth()->user()?->getDivisionScopeLabel();

        $laporanPembelian = $this->buildPembelianQuery($filters, $allowedDepartmentIds)
            ->paginate(10)
            ->appends($request->query());

        return view('laporan.pembelian.index', compact('laporanPembelian', 'filters', 'divisionScopeLabel'));
    }

    public function exportPembelian(Request $request, string $format)
    {
        $filters = [
            'search' => $request->input('search'),
            'status' => $request->input('status'),
        ];

        $allowedDepartmentIds = auth()->user()?->getAllowedDepartmentIds();
        $divisionScopeLabel = auth()->user()?->getDivisionScopeLabel();

        $laporanPembelian = $this->buildPembelianQuery($filters, $allowedDepartmentIds)->get();

        $extension = $format === 'csv' ? 'csv' : 'xlsx';
        $writerType = $extension === 'csv'
            ? \Maatwebsite\Excel\Excel::CSV
            : \Maatwebsite\Excel\Excel::XLSX;
        $filename = $this->buildFilename('laporan-pembelian', $divisionScopeLabel, $extension);

        return Excel::download(new LaporanTransaksiPembelianExport($laporanPembelian, $divisionScopeLabel), $filename, $writerType);
    }

    public function pemusnahan(Request $request)
    {
        $filters = [
            'search' => $request->input('search'),
            'metode_pemusnahan' => $request->input('metode_pemusnahan'),
        ];

        $allowedDepartmentIds = auth()->user()?->getAllowedDepartmentIds();
        $divisionScopeLabel = auth()->user()?->getDivisionScopeLabel();

        $laporanPemusnahan = $this->buildPemusnahanQuery($filters, $allowedDepartmentIds)
            ->paginate(10)
            ->appends($request->query());

        $metodeList = TransaksiPemusnahan::METODE_LIST;

        return view('laporan.pemusnahan.index', compact('laporanPemusnahan', 'filters', 'metodeList', 'divisionScopeLabel'));
    }

    public function exportPemusnahan(Request $request, string $format)
    {
        $filters = [
            'search' => $request->input('search'),
            'metode_pemusnahan' => $request->input('metode_pemusnahan'),
        ];

        $allowedDepartmentIds = auth()->user()?->getAllowedDepartmentIds();
        $divisionScopeLabel = auth()->user()?->getDivisionScopeLabel();

        $laporanPemusnahan = $this->buildPemusnahanQuery($filters, $allowedDepartmentIds)->get();

        $extension = $format === 'csv' ? 'csv' : 'xlsx';
        $writerType = $extension === 'csv'
            ? \Maatwebsite\Excel\Excel::CSV
            : \Maatwebsite\Excel\Excel::XLSX;
        $filename = $this->buildFilename('laporan-pemusnahan', $divisionScopeLabel, $extension);

        return Excel::download(new LaporanPemusnahanExport($laporanPemusnahan, $divisionScopeLabel), $filename, $writerType);
    }

    private function buildFilename(string $base, ?string $divisionScopeLabel, string $extension): string
    {
        $divPart = $divisionScopeLabel ? ('-divisi-' . Str::slug($divisionScopeLabel)) : '';

        return $base . $divPart . '-' . now()->format('Ymd-His') . '.' . $extension;
    }

    private function buildPemusnahanQuery(array $filters, ?array $allowedDepartmentIds = null): Builder
    {
        $search = trim((string) ($filters['search'] ?? ''));

        $query = TransaksiPemusnahan::query()
            ->with(['aset:id,kode_aset,nama_aset,department_id']);

        if (is_array($allowedDepartmentIds)) {
            if (empty($allowedDepartmentIds)) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereHas('aset', fn (Builder $q) => $q->whereIn('department_id', $allowedDepartmentIds));
            }
        }

        return $query
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $sub) use ($search) {
                    $sub->whereHas('aset', function (Builder $asetQuery) use ($search) {
                        $asetQuery->where('nama_aset', 'like', "%{$search}%")
                            ->orWhere('kode_aset', 'like', "%{$search}%");
                    })
                    ->orWhere('kode_transaksi', 'like', "%{$search}%")
                    ->orWhere('alasan_pemusnahan', 'like', "%{$search}%")
                    ->orWhere('metode_pemusnahan', 'like', "%{$search}%")
                    ->orWhere('penanggung_jawab', 'like', "%{$search}%");
                });
            })
            ->when($filters['metode_pemusnahan'] ?? null, function (Builder $query, $metode) {
                $query->where('metode_pemusnahan', $metode);
            })
            ->orderByDesc('tanggal_pemusnahan');
    }

    private function buildDataAsetQuery(array $filters, ?array $allowedDepartmentIds = null): Builder
    {
        $search = trim((string) ($filters['search'] ?? ''));

        $query = DataAsetKolektif::query()
            ->select([
                'id', 'kode_aset', 'nama_aset', 'kategori_id', 'department_id',
                'lokasi_id', 'kondisi_id', 'pengelola_id', 'jumlah_barang',
                'tahun_pengadaan', 'nilai_pengadaan_per_unit', 'nilai_pengadaan_total',
                'status_kepemilikan', 'is_active', 'created_at',
            ])
            ->with([
                'kategori:id,nama_kategori',
                'lokasi:id,nama_lokasi,sub_lokasi',
                'kondisi:id,nama_kondisi',
                'pengelola:id,nama_pengelola',
            ]);

        if (is_array($allowedDepartmentIds)) {
            if (empty($allowedDepartmentIds)) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('department_id', $allowedDepartmentIds);
            }
        }

        return $query
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $subQuery) use ($search) {
                    $subQuery->where('nama_aset', 'like', "%{$search}%")
                        ->orWhere('kode_aset', 'like', "%{$search}%")
                        ->orWhereHas('kategori', function (Builder $kategoriQuery) use ($search) {
                            $kategoriQuery->where('nama_kategori', 'like', "%{$search}%");
                        })
                        ->orWhereHas('lokasi', function (Builder $lokasiQuery) use ($search) {
                            $lokasiQuery->where('nama_lokasi', 'like', "%{$search}%")
                                ->orWhere('sub_lokasi', 'like', "%{$search}%");
                        })
                        ->orWhereHas('pengelola', function (Builder $pengelolaQuery) use ($search) {
                            $pengelolaQuery->where('nama_pengelola', 'like', "%{$search}%");
                        });
                });
            })
            ->when($filters['kategori_id'] ?? null, function (Builder $query, $kategoriId) {
                $query->where('kategori_id', $kategoriId);
            })
            ->when($filters['lokasi_id'] ?? null, function (Builder $query, $lokasiId) {
                $query->where('lokasi_id', $lokasiId);
            })
            ->when($filters['kondisi_id'] ?? null, function (Builder $query, $kondisiId) {
                $query->where('kondisi_id', $kondisiId);
            })
            ->when(isset($filters['status']) && $filters['status'] !== '' && $filters['status'] !== null, function (Builder $query) use ($filters) {
                $query->where('is_active', $filters['status'] === 'aktif');
            })
            ->orderBy('kode_aset');
    }

    private function buildMutasiAsetQuery(array $filters, ?array $allowedDepartmentIds = null): Builder
    {
        $query = TransaksiMutasiAset::query()
            ->with([
                'aset:id,kode_aset,nama_aset,department_id',
                'lokasiLama:id,nama_lokasi,sub_lokasi',
                'lokasiBaru:id,nama_lokasi,sub_lokasi',
            ]);

        if (is_array($allowedDepartmentIds)) {
            if (empty($allowedDepartmentIds)) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereHas('aset', fn (Builder $q) => $q->whereIn('department_id', $allowedDepartmentIds));
            }
        }

        $search = trim((string) ($filters['search'] ?? ''));

        return $query
            ->when($search !== '', function (Builder $q) use ($search) {
                $q->where(function (Builder $sub) use ($search) {
                    $sub->where('nomor_mutasi', 'like', "%{$search}%")
                        ->orWhereHas('aset', function (Builder $asetQ) use ($search) {
                            $asetQ->where('nama_aset', 'like', "%{$search}%")
                                ->orWhere('kode_aset', 'like', "%{$search}%");
                        });
                });
            })
            ->when($filters['status'] ?? null, function (Builder $query, $status) {
                $query->where('status', $status);
            })
            ->when($filters['jenis'] ?? null, function (Builder $query, $jenis) {
                $query->where('jenis_mutasi', $jenis);
            })
            ->orderByDesc('tanggal_mutasi')
            ->orderByDesc('created_at');
    }

    private function buildPembelianQuery(array $filters, ?array $allowedDepartmentIds = null): Builder
    {
        $query = TransaksiPembelian::query()
            ->withCount('items');

        if (is_array($allowedDepartmentIds)) {
            if (empty($allowedDepartmentIds)) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('department_id', $allowedDepartmentIds);
            }
        }

        return $query
            ->search($filters['search'] ?? null)
            ->when($filters['status'] ?? null, function (Builder $query, $status) {
                $query->where('status', $status);
            })
            ->orderByDesc('tanggal_pembelian')
            ->orderByDesc('created_at');
    }
}
