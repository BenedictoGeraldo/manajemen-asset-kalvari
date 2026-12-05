<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak QR Unit - {{ $aset->nama_aset }} ({{ date('d-m-Y') }})</title>
    <style>
        @page {
            size: A4;
            margin: 0.5cm;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            background: #fff;
        }
        .container {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 5px;
            padding: 5px;
        }
        .label-card {
            border: 1px dashed #ddd;
            padding: 8px;
            height: 3.5cm;
            display: flex;
            flex-direction: row;
            align-items: center;
            justify-content: space-between;
            page-break-inside: avoid;
            break-inside: avoid;
            background: #fff;
            box-sizing: border-box;
        }
        .qr-section {
            flex: 0 0 32%;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .info-section {
            flex: 1;
            padding-left: 8px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            text-align: left;
            overflow: hidden;
        }
        .church-name {
            font-size: 7.5pt;
            font-weight: bold;
            color: #4b5563;
            text-transform: uppercase;
            margin-bottom: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .asset-name {
            font-size: 9.5pt;
            font-weight: 800;
            color: #000;
            margin-bottom: 3px;
            line-height: 1.15;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .unit-code {
            font-family: 'Courier New', Courier, monospace;
            font-size: 8.5pt;
            font-weight: bold;
            background: #f3f4f6;
            padding: 2px 4px;
            border-radius: 2px;
            display: inline-block;
            margin-top: 2px;
            word-break: break-all;
        }
        .asset-meta {
            font-size: 7pt;
            color: #6b7280;
            margin-top: 3px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        @media print {
            body {
                background: none;
            }
            .no-print {
                display: none !important;
            }
            .label-card {
                border: 1px solid #eee;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }

        .no-print-bar {
            background: #1f2937;
            color: white;
            padding: 10px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            gap: 12px;
        }
        .no-print-title {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            font-size: 14px;
        }
        .badge-total {
            padding: 4px 10px;
            background: #374151;
            border-radius: 4px;
            font-size: 12px;
            color: #e5e7eb;
        }
        .no-print-actions {
            display: flex;
            gap: 8px;
        }
        .btn-print {
            background: #3b82f6;
            color: white;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
            border: none;
            font-size: 13px;
        }
        .btn-print:hover {
            background: #2563eb;
        }
        .btn-close {
            background: #4b5563;
            color: white;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
            border: none;
            font-size: 13px;
        }
        .btn-close:hover {
            background: #6b7280;
        }
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6b7280;
        }
    </style>
</head>
<body>
    @php
        $orgName = setting('org_name', 'Gereja Kalvari');
    @endphp

    <div class="no-print-bar no-print">
        <div class="no-print-title">
            <strong>Preview Cetak QR Unit &mdash; {{ $aset->nama_aset }}</strong>
            <span class="badge-total">Menampilkan {{ $units->count() }} dari {{ $totalUnit }} Unit</span>
        </div>
        <div class="no-print-actions">
            <button type="button" onclick="window.print()" class="btn-print">Cetak Label</button>
            <button type="button" onclick="window.close()" class="btn-close">Tutup</button>
        </div>
    </div>

    <div class="container">
        @foreach($units as $unit)
            <div class="label-card">
                <div class="qr-section">
                    {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(78)->margin(1)->generate(route('qr.unit.scan', $unit->kode_unit)) !!}
                </div>
                <div class="info-section">
                    <div class="church-name">{{ $orgName }}</div>
                    <div class="asset-name">{{ $aset->nama_aset }}</div>
                    <div class="unit-code">{{ $unit->kode_unit }}</div>
                    <div class="asset-meta">
                        Unit #{{ $unit->nomor_urut }}/{{ $totalUnit }} &bull; {{ $aset->lokasi?->nama_lokasi ?? '-' }}
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if($units->isEmpty())
        <div class="empty-state">
            <h2>Tidak ada unit untuk dicetak</h2>
            <p>Silakan tutup halaman ini dan pilih minimal satu unit.</p>
        </div>
    @endif
</body>
</html>
