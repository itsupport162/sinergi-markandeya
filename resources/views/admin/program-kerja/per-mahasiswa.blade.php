@extends('layouts.admin')

@section('title', 'Program Kerja per Mahasiswa')

@section('content')
<div class="space-y-6">
    <div>
        <h2 class="text-3xl font-semibold text-gray-900">Program Kerja per Mahasiswa</h2>
        <p class="mt-1 text-gray-500">{{ $daftarMahasiswa->total() }} mahasiswa</p>
    </div>

    <form method="GET" action="{{ route('admin.program-kerja.per-mahasiswa') }}">
        <label for="cari-mahasiswa" class="block mb-2 text-sm font-medium text-gray-700">Cari berdasarkan nama atau NIM</label>
        <div class="flex flex-wrap items-center gap-2">
            <input id="cari-mahasiswa" name="q" type="search" value="{{ $search }}" class="w-full sm:max-w-xs rounded-xl border-gray-300">
            <button type="submit" class="px-4 py-2 rounded-xl bg-primary-600 text-white font-medium hover:bg-primary-700">Cari</button>
            @if ($search !== '')
                <a href="{{ route('admin.program-kerja.per-mahasiswa') }}" class="px-4 py-2 text-sm font-medium text-primary-700 hover:underline">Hapus pencarian</a>
            @endif
        </div>
    </form>

    <div class="overflow-x-auto rounded-xl border border-gray-100 bg-white shadow-sm">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-100 bg-gray-50 text-gray-600">
                <tr>
                    <th scope="col" class="px-6 py-4">NIM</th>
                    <th scope="col" class="px-6 py-4">Nama</th>
                    <th scope="col" class="px-6 py-4">Program Studi</th>
                    <th scope="col" class="px-6 py-4">Jumlah Program Individu</th>
                    <th scope="col" class="px-6 py-4">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 text-gray-700">
                @forelse ($daftarMahasiswa as $mahasiswa)
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4">{{ $mahasiswa->nim }}</td>
                        <td class="px-6 py-4 font-medium">{{ $mahasiswa->nama }}</td>
                        <td class="px-6 py-4">{{ $mahasiswa->prodi_full ?? '-' }}</td>
                        <td class="px-6 py-4">{{ $mahasiswa->program_kerja_individu_count }}</td>
                        <td class="px-6 py-4">
                            <a href="{{ route('admin.program-kerja.per-mahasiswa.detail', ['mahasiswa' => $mahasiswa, 'q' => $search !== '' ? $search : null, 'page' => $daftarMahasiswa->currentPage()]) }}" class="whitespace-nowrap font-medium text-primary-700 hover:underline">Lihat Program Kerja</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center text-gray-500">{{ $search === '' ? 'Belum ada data mahasiswa.' : 'Tidak ada mahasiswa yang cocok dengan pencarian.' }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $daftarMahasiswa->links() }}
</div>
@endsection
