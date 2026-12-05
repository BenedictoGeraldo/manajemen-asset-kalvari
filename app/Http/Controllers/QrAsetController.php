<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\DataAsetKolektif;
use App\Models\DataAsetUnit;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class QrAsetController extends Controller
{
    /**
     * Download QR Code image (SVG format)
     */
    public function download($id)
    {
        $aset = DataAsetKolektif::findOrFail($id);
        
        $scanUrl = url('/qr/'.$aset->id.'/scan');
        
        $qrCode = QrCode::format('svg')
                    ->size(300)
                    ->margin(1)
                    ->generate($scanUrl);

        $filename = 'QR_Aset_' . ($aset->kode_aset ?? $aset->id) . '.svg';

        return response($qrCode)
            ->header('Content-type', 'image/svg+xml')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
    }

    /**
     * Scan QR Code result page
     */
    public function scanResult($id)
    {
        // Get aset details along with relations to display
        $aset = DataAsetKolektif::with(['lokasi', 'kategori', 'kondisi', 'pengelola'])->findOrFail($id);
        return view('qr.scan-result', compact('aset'));
    }

    /**
     * Halaman hasil scan QR untuk satu unit barang.
     */
    public function scanUnit(string $kodeUnit)
    {
        $unit = DataAsetUnit::with(['kondisi', 'aset.lokasi', 'aset.kategori', 'aset.kondisi', 'aset.pengelola'])
            ->where('kode_unit', $kodeUnit)
            ->firstOrFail();

        // Aset induk sudah dihapus
        abort_if(!$unit->aset, 404);

        $aset = $unit->aset;
        $totalUnit = DataAsetUnit::where('data_aset_kolektif_id', $aset->id)->count();

        return view('qr.unit-scan-result', compact('unit', 'aset', 'totalUnit'));
    }
}
