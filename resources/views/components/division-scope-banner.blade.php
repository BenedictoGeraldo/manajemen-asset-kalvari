@props(['label' => null])

@if(!empty($label))
    <div class="mb-4 p-3.5 bg-amber-50 border border-amber-300 rounded-lg flex items-center gap-3 text-sm text-amber-900">
        <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-amber-200 text-amber-900 font-bold text-xs shrink-0">i</span>
        <div>
            <strong>Cakupan Data Khusus Divisi:</strong>
            Halaman dan hasil export/cetak ini hanya menampilkan data milik <strong>{{ $label }}</strong> (beserta sub-divisinya).
        </div>
    </div>
@endif
