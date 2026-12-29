@extends('layouts.dosen')

@section('title', 'Nilai Kelompok KKN')

@section('content')
<div class="space-y-8">
    <div class="bg-white p-8 rounded-xl shadow-sm border border-gray-100">
        <h3 class="text-2xl font-bold text-gray-800">Nilai Kelompok KKN</h3>
        <p class="text-gray-500 text-sm">Pilih desa untuk menilai seluruh anggota kelompok yang ditugaskan kepada Anda dalam satu halaman.</p>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <form method="GET" action="{{ route('dosen.nilai-kelompok.index') }}" class="flex flex-wrap items-end gap-4">
            <div class="flex-1 min-w-[180px]">
                <label for="tahun_akademik" class="block text-xs font-bold text-gray-500 mb-2">Tahun Akademik</label>
                <select id="tahun_akademik" name="tahun_akademik" class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl text-sm font-medium text-gray-700">
                    <option value="">Semua Tahun</option>
                    @foreach($tahunAkademiks as $ta)
                        <option value="{{ $ta->tahun }} {{ $ta->semester }}" {{ $selectedTA == $ta->tahun.' '.$ta->semester ? 'selected' : '' }}>
                            {{ $ta->tahun }} {{ $ta->semester }} {{ $ta->is_active ? '(Aktif)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="px-6 py-3 bg-primary-600 hover:bg-primary-700 text-white font-bold rounded-xl text-sm transition-colors">Filter</button>
        </form>
    </div>

    @foreach($daftar as $peran => $data)
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-6 border-b border-gray-100">
            <h4 class="text-lg font-bold text-gray-800">Sebagai {{ $data['label'] }}</h4>
            @if($data['tanpa_lokasi'] > 0)
                <p class="text-sm text-amber-600">{{ $data['tanpa_lokasi'] }} mahasiswa belum ditempatkan di desa, sehingga belum masuk kelompok mana pun.</p>
            @endif
        </div>
        @if($data['kelompok']->isNotEmpty())
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="bg-gray-50">
                        <th class="px-6 py-4 text-xs font-bold text-gray-500">Kelompok</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 text-center">Sudah dinilai</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($data['kelompok'] as $kelompok)
                    <tr>
                        <td class="px-6 py-4 text-sm font-bold text-gray-800">Desa {{ $kelompok['lokasi']->desa }}</td>
                        <td class="px-6 py-4 text-sm text-center {{ $kelompok['dinilai'] === $kelompok['total'] ? 'text-emerald-600' : 'text-amber-600' }}">{{ $kelompok['dinilai'] }} dari {{ $kelompok['total'] }}</td>
                        <td class="px-6 py-4 text-right">
                            <a href="{{ route('dosen.nilai-kelompok.show', ['peran' => $peran, 'lokasi' => $kelompok['lokasi']->id, 'tahun_akademik' => $selectedTA ?? '']) }}" class="inline-flex items-center px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white rounded-xl text-xs font-bold">Nilai Kelompok</a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @else
        <p class="p-6 text-sm text-gray-500">Belum ada kelompok KKN yang ditugaskan kepada Anda pada periode ini.</p>
        @endif
    </div>
    @endforeach
</div>
@endsection
