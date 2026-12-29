@extends('layouts.dosen')

@section('title', 'Nilai Kelompok KKN')

@section('content')
<div class="space-y-6">
    <div class="bg-white p-8 rounded-xl shadow-sm border border-gray-100">
        <a href="{{ route('dosen.nilai-kelompok.index', ['tahun_akademik' => $selectedTA ?? '']) }}" class="text-sm font-bold text-primary-600">&larr; Daftar kelompok</a>
        <h3 class="text-2xl font-bold text-gray-800 mt-2">Desa {{ $lokasi->desa }}</h3>
        <p class="text-gray-500 text-sm">Penilaian sebagai {{ $label }} untuk {{ $anggota->count() }} anggota{{ $selectedTA ? ', '.$selectedTA : '' }}.</p>
        @if($anggotaLain > 0)
            <p class="text-sm text-amber-600 mt-2">{{ $anggotaLain }} anggota lain di desa ini tidak ditugaskan kepada Anda, sehingga tidak ditampilkan.</p>
        @endif
    </div>

    @if(session('success'))
    <div role="status" class="bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-xl p-4 text-sm font-bold">{{ session('success') }}</div>
    @endif

    @if($errors->any())
    <div role="alert" class="bg-red-50 border border-red-200 text-red-600 rounded-xl p-4 text-sm">
        <p class="font-bold">Nilai belum disimpan:</p>
        @foreach(array_unique($errors->all()) as $error)
            <p>{{ $error }}</p>
        @endforeach
    </div>
    @endif

    <form id="form-nilai-kelompok" action="{{ route('dosen.nilai-kelompok.simpan', ['peran' => $peran, 'lokasi' => $lokasi->id]) }}" method="POST" class="space-y-6">
        @csrf
        <input type="hidden" name="tahun_akademik" value="{{ $selectedTA }}">

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <h4 class="text-lg font-bold text-gray-800">Isi untuk seluruh kelompok</h4>
            <p class="text-sm text-gray-500 mb-4">Masukkan nilai kelompok, terapkan ke tabel, lalu sesuaikan nilai tiap anggota bila perlu. Nilai baru tersimpan setelah Anda menekan Simpan.</p>
            <div class="flex flex-wrap items-end gap-4">
                @foreach($fields as $field => $nama)
                <div>
                    <label for="kelompok-{{ $field }}" class="block text-xs font-bold text-gray-500 mb-2">{{ $nama }}</label>
                    <input id="kelompok-{{ $field }}" data-kelompok="{{ $field }}" type="number" min="0" max="100" step="0.1" class="w-24 px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm">
                </div>
                @endforeach
                <button type="button" data-terapkan="kosong" class="px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white font-bold rounded-xl text-sm">Isi yang kosong</button>
                <button type="button" data-terapkan="semua" class="px-4 py-2 bg-white border border-gray-200 text-primary-600 font-bold rounded-xl text-sm">Ganti semua</button>
            </div>
            @if($peran === 'penguji')
            <label for="kelompok-catatan" class="block text-xs font-bold text-gray-500 mb-2 mt-4">Catatan / revisi kelompok (opsional)</label>
            <textarea id="kelompok-catatan" data-kelompok="catatan" rows="2" maxlength="5000" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm"></textarea>
            @endif
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-gray-50">
                            <th class="px-4 py-4 text-xs font-bold text-gray-500">Anggota</th>
                            @foreach($fields as $nama)
                            <th class="px-4 py-4 text-xs font-bold text-gray-500">{{ $nama }}</th>
                            @endforeach
                            @if($peran === 'penguji')
                            <th class="px-4 py-4 text-xs font-bold text-gray-500">Rata-rata tersimpan</th>
                            <th class="px-4 py-4 text-xs font-bold text-gray-500">Catatan / revisi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($anggota as $item)
                        <tr>
                            <td class="px-4 py-4">
                                <p class="text-sm font-bold text-gray-800">{{ $item->mahasiswa->nama }}@if($item->mahasiswa->penempatankkn?->is_ketua) <span class="text-xs text-primary-600">(Ketua)</span>@endif</p>
                                <p class="text-xs text-gray-500">{{ $item->nim }}</p>
                            </td>
                            @foreach($fields as $field => $nama)
                            <td class="px-4 py-4">
                                <input type="number" min="0" max="100" step="0.1" name="anggota[{{ $item->id }}][{{ $field }}]" data-anggota="{{ $field }}" value="{{ old('anggota.'.$item->id.'.'.$field, $item->$field) }}" aria-label="{{ $nama }}, {{ $item->mahasiswa->nama }}" class="w-24 px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm">
                            </td>
                            @endforeach
                            @if($peran === 'penguji')
                            <td class="px-4 py-4 text-sm font-bold text-primary-700">{{ $item->nilai ?? '-' }}</td>
                            <td class="px-4 py-4">
                                <textarea name="anggota[{{ $item->id }}][catatan]" data-anggota="catatan" rows="2" maxlength="5000" aria-label="Catatan, {{ $item->mahasiswa->nama }}" class="min-w-[180px] w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm">{{ old('anggota.'.$item->id.'.catatan', $item->catatan) }}</textarea>
                            </td>
                            @endif
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-6 border-t border-gray-100 flex flex-wrap items-center justify-between gap-4">
                <p class="text-sm text-gray-500">Anggota yang belum dinilai boleh dibiarkan kosong dan diisi nanti.</p>
                <button type="submit" class="px-6 py-3 bg-primary-600 hover:bg-primary-700 text-white font-bold rounded-xl text-sm">Simpan Nilai Kelompok</button>
            </div>
        </div>
    </form>
</div>

<script>
document.querySelectorAll('[data-terapkan]').forEach(function (button) {
    button.addEventListener('click', function () {
        var form = document.getElementById('form-nilai-kelompok');
        form.querySelectorAll('[data-kelompok]').forEach(function (source) {
            if (source.value === '') return;
            form.querySelectorAll('[data-anggota="' + source.dataset.kelompok + '"]').forEach(function (target) {
                if (button.dataset.terapkan === 'semua' || target.value === '') target.value = source.value;
            });
        });
    });
});
</script>
@endsection
