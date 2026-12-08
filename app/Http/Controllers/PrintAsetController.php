<?php

namespace App\Http\Controllers;

use App\Models\DataAsetKolektif;
use App\Models\Department;
use App\Models\MasterKategori;
use App\Models\MasterLokasi;
use Illuminate\Http\Request;

class PrintAsetController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $allowedDepartmentIds = $user?->getAllowedDepartmentIds();
        $divisionScopeLabel = $user?->getDivisionScopeLabel();

        $departmentQuery = Department::orderBy('name');
        if (is_array($allowedDepartmentIds)) {
            if (empty($allowedDepartmentIds)) {
                $departmentQuery->whereRaw('1 = 0');
            } else {
                $departmentQuery->whereIn('id', $allowedDepartmentIds);
            }
        }

        $departments = $departmentQuery->get();
        $lokasis = MasterLokasi::orderBy('nama_lokasi')->get();
        $kategoris = MasterKategori::orderBy('nama_kategori')->get();

        return view('laporan.print-qr.index', compact('departments', 'lokasis', 'kategoris', 'divisionScopeLabel'));
    }

    public function generate(Request $request)
    {
        $user = auth()->user();
        $allowedDepartmentIds = $user?->getAllowedDepartmentIds();
        $divisionScopeLabel = $user?->getDivisionScopeLabel();

        $query = DataAsetKolektif::query()
            ->select(['id', 'kode_aset', 'nama_aset', 'lokasi_id', 'department_id', 'kategori_id', 'is_active'])
            ->with(['lokasi:id,nama_lokasi', 'department:id,name', 'kategori:id,nama_kategori'])
            ->active();

        if (is_array($allowedDepartmentIds)) {
            if (empty($allowedDepartmentIds)) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('department_id', $allowedDepartmentIds);
            }
        }

        if ($request->filled('department_id')) {
            $reqDeptId = (int) $request->department_id;
            if (!is_array($allowedDepartmentIds) || in_array($reqDeptId, $allowedDepartmentIds, true)) {
                $query->where('department_id', $reqDeptId);
            }
        }

        if ($request->filled('lokasi_id')) {
            $query->where('lokasi_id', (int) $request->lokasi_id);
        }

        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', (int) $request->kategori_id);
        }

        $assets = $query->orderBy('kode_aset')->get();

        return view('laporan.print-qr.print', compact('assets', 'divisionScopeLabel'));
    }
}
