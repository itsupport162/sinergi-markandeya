@extends('layouts.dosen')

@section('title', 'Monev KKN per Desa')

@section('content')
@php $inputClass = 'px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm'; @endphp
<div class="space-y-6">
    <div class="bg-white p-8 rounded-xl shadow-sm border border-gray-100">
        <a href="{{ route('dosen.program-kerja.monev-dashboard') }}" class="text-sm font-bold text-primary-600">&larr; Daftar penugasan Monev</a>
        <h3 class="text-2xl font-bold text-gray-800 mt-2">Monev Desa {{ $lokasi->desa }}</h3>
        <p class="text-gray-500 text-sm">{{ $anggota->count() }} penugasan{{ $tahunAkademik !== '' ? ', '.$tahunAkademik : '' }}. Hanya mahasiswa yang ditugaskan kepada Anda yang ditampilkan.</p>
        <nav aria-label="Tahap Monev" class="flex flex-wrap gap-2 mt-4">
            @foreach($daftarTahap as $ke => $nama)
            <a href="{{ route('dosen.program-kerja.monev-kelompok', ['lokasi' => $lokasi->id, 'tahun_akademik' => $tahunAkademik, 'tahap' => $ke]) }}" @if($ke === $tahapKe) aria-current="page" @endif class="px-4 py-2 rounded-xl text-sm font-bold border {{ $ke === $tahapKe ? 'bg-primary-600 text-white border-primary-600' : 'bg-white text-primary-600 border-gray-200' }}">
                Monev {{ $ke }} <span class="text-xs font-medium">({{ $nama }}, {{ $terisi[$ke] }} dari {{ $anggota->count() }})</span>
            </a>
            @endforeach
        </nav>
    </div>

    @if(session('success'))
    <div role="status" class="bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-xl p-4 text-sm font-bold">{{ session('success') }}</div>
    @endif

    @if($errors->any())
    <div role="alert" class="bg-red-50 border border-red-200 text-red-600 rounded-xl p-4 text-sm">
        <p class="font-bold">Monev belum disimpan:</p>
        @foreach(array_unique($errors->all()) as $error)
            <p>{{ $error }}</p>
        @endforeach
    </div>
    @endif

    <form id="form-monev-desa" action="{{ route('dosen.program-kerja.monev-kelompok.simpan', $lokasi->id) }}" method="POST" class="space-y-6">
        @csrf
        <input type="hidden" name="tahap_ke" value="{{ $tahapKe }}">
        <input type="hidden" name="tahun_akademik" value="{{ $tahunAkademik }}">

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <h4 class="text-lg font-bold text-gray-800">Isi untuk seluruh anggota</h4>
            <p class="text-sm text-gray-500 mb-4">Isi di sini, terapkan ke tabel, lalu sesuaikan tiap mahasiswa bila perlu. Data baru tersimpan setelah Anda menekan Simpan.</p>
            <div class="flex flex-wrap items-end gap-4">
                <div>
                    <label for="desa-nilai" class="block text-xs font-bold text-gray-500 mb-2">Nilai (0-100)</label>
                    <input id="desa-nilai" data-desa="nilai" type="number" min="0" max="100" step="0.1" class="w-24 {{ $inputClass }}">
                </div>
                <div>
                    <label for="desa-tanggal" class="block text-xs font-bold text-gray-500 mb-2">Tanggal Monev</label>
                    <input id="desa-tanggal" data-desa="tanggal_monev" type="date" class="{{ $inputClass }}">
                </div>
                <div class="flex-1 min-w-[220px]">
                    <label for="desa-link" class="block text-xs font-bold text-gray-500 mb-2">Tautan Google Drive (opsional)</label>
                    <input id="desa-link" data-desa="link_monev" type="url" maxlength="1000" placeholder="https://drive.google.com/..." class="w-full {{ $inputClass }}">
                </div>
            </div>
            <label for="desa-catatan" class="block text-xs font-bold text-gray-500 mb-2 mt-4">Catatan &amp; hasil evaluasi</label>
            <textarea id="desa-catatan" data-desa="catatan" rows="3" maxlength="5000" class="w-full {{ $inputClass }}"></textarea>
            <div class="flex flex-wrap gap-3 mt-4">
                <button type="button" data-terapkan="kosong" class="px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white font-bold rounded-xl text-sm">Isi yang kosong</button>
                <button type="button" data-terapkan="semua" class="px-4 py-2 bg-white border border-gray-200 text-primary-600 font-bold rounded-xl text-sm">Ganti semua</button>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-gray-50">
                            @foreach(['Mahasiswa', 'Nilai', 'Catatan & hasil evaluasi', 'Tanggal', 'Tautan Google Drive'] as $kolom)
                            <th class="px-4 py-4 text-xs font-bold text-gray-500">{{ $kolom }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($anggota as $item)
                        @php
                            $id = $item['monev']->id;
                            $nama = $item['mahasiswa']->nama;
                            $tahap = $item['monev']->getTahap($tahapKe);
                        @endphp
                        <tr class="align-top">
                            <td class="px-4 py-4 min-w-[180px]">
                                <p class="text-sm font-bold text-gray-800">{{ $nama }}@if($item['penempatan']->is_ketua) <span class="text-xs text-primary-600">(Ketua)</span>@endif</p>
                                <p class="text-xs text-gray-500">{{ $item['mahasiswa']->nim }}</p>
                                @if($item['monev']->individuProgram)<p class="text-xs text-gray-500 mt-1">{{ $item['monev']->individuProgram->judul }}</p>@endif
                            </td>
                            <td class="px-4 py-4"><input type="number" min="0" max="100" step="0.1" name="anggota[{{ $id }}][nilai]" data-anggota="nilai" value="{{ old("anggota.$id.nilai", $tahap->nilai) }}" aria-label="Nilai, {{ $nama }}" class="w-24 {{ $inputClass }}"></td>
                            <td class="px-4 py-4"><textarea name="anggota[{{ $id }}][catatan]" data-anggota="catatan" rows="3" maxlength="5000" aria-label="Catatan, {{ $nama }}" class="min-w-[240px] w-full {{ $inputClass }}">{{ old("anggota.$id.catatan", $tahap->catatan) }}</textarea></td>
                            <td class="px-4 py-4"><input type="date" name="anggota[{{ $id }}][tanggal_monev]" data-anggota="tanggal_monev" value="{{ old("anggota.$id.tanggal_monev", $tahap->tanggal_monev?->format('Y-m-d')) }}" aria-label="Tanggal, {{ $nama }}" class="{{ $inputClass }}"></td>
                            <td class="px-4 py-4"><input type="url" maxlength="1000" name="anggota[{{ $id }}][link_monev]" data-anggota="link_monev" value="{{ old("anggota.$id.link_monev", $tahap->link_monev) }}" aria-label="Tautan, {{ $nama }}" class="min-w-[180px] w-full {{ $inputClass }}"></td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-6 border-t border-gray-100 flex flex-wrap items-center justify-between gap-4">
                <p class="text-sm text-gray-500">Baris kosong dilewati. Tanggal yang kosong diisi tanggal hari ini.</p>
                <button type="submit" class="px-6 py-3 bg-primary-600 hover:bg-primary-700 text-white font-bold rounded-xl text-sm">Simpan Monev {{ $tahapKe }}</button>
            </div>
        </div>
    </form>
</div>

<script>
(function () {
    var form = document.getElementById('form-monev-desa');
    var berubah = false;
    form.addEventListener('input', function () { berubah = true; });
    form.addEventListener('submit', function () { berubah = false; });
    window.addEventListener('beforeunload', function (event) { if (berubah) event.preventDefault(); });
    form.querySelectorAll('[data-terapkan]').forEach(function (button) {
        button.addEventListener('click', function () {
            form.querySelectorAll('[data-desa]').forEach(function (source) {
                if (source.value === '') return;
                form.querySelectorAll('[data-anggota="' + source.dataset.desa + '"]').forEach(function (target) {
                    if (button.dataset.terapkan === 'semua' || target.value === '') { target.value = source.value; berubah = true; }
                });
            });
        });
    });
})();
</script>
@endsection
