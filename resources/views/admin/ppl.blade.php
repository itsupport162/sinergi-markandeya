@extends('layouts.admin')

@section('title', 'Peserta PPL')

@section('content')
<div class="space-y-6">
    @include('admin._import_mahasiswa')

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <div class="flex-1">
            <form action="{{ route('admin.peserta.ppl') }}" method="GET" class="mt-2 flex items-center space-x-2">
                <select name="ta" onchange="this.form.submit()" class="text-xs font-bold bg-slate-50 border-none rounded-lg focus:ring-emerald-500">
                    <option value="">Semua Tahun Akademik</option>
                    @foreach($tahunAkademiks as $ta)
                        <option value="{{ $ta->tahun }} {{ $ta->semester }}" {{ request('ta') == ($ta->tahun . ' ' . $ta->semester) ? 'selected' : '' }}>
                            {{ $ta->tahun }} - {{ $ta->semester }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>
        <div class="flex space-x-2">
            <a href="{{ route('admin.mahasiswa.create', ['kegiatan' => 'PPL']) }}" class="inline-flex items-center justify-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl transition-all duration-300 shadow-md shadow-emerald-100">
                <i class="fas fa-plus mr-2"></i>
                Tambah Peserta
            </a>
            <a href="{{ route('admin.export.ppl', ['ta' => request('ta')]) }}" class="inline-flex items-center justify-center px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold rounded-xl transition-all duration-300">
                <i class="fas fa-file-csv mr-2"></i>
                CSV
            </a>
            <a href="{{ route('admin.print.ppl', ['ta' => request('ta')]) }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center px-4 py-2 bg-red-50 text-red-600 hover:bg-red-600 hover:text-white font-bold rounded-xl transition-all duration-300">
                <i class="fas fa-file-pdf mr-2"></i>
                Cetak PDF
            </a>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-6 overflow-x-auto">
            <table class="w-full text-left border-separate border-spacing-0" id="pplTable">
                <thead>
                    <tr>
                        <th class="px-6 py-4 bg-gray-50/50 text-xs font-bold text-gray-400 uppercase tracking-widest border-b border-gray-100 rounded-tl-2xl">No</th>
                        <th class="px-6 py-4 bg-gray-50/50 text-xs font-bold text-gray-400 uppercase tracking-widest border-b border-gray-100">Mahasiswa</th>
                        <th class="px-6 py-4 bg-gray-50/50 text-xs font-bold text-gray-400 uppercase tracking-widest border-b border-gray-100">Program Studi</th>
                        <th class="px-6 py-4 bg-gray-50/50 text-xs font-bold text-gray-400 uppercase tracking-widest border-b border-gray-100">Sekolah</th>
                        @include('admin._header_dosen')
                        <th class="px-6 py-4 bg-gray-50/50 text-xs font-bold text-gray-400 uppercase tracking-widest border-b border-gray-100 text-center">Publikasi</th>
                        <th class="px-6 py-4 bg-gray-50/50 text-xs font-bold text-gray-400 uppercase tracking-widest border-b border-gray-100 text-center">Nilai Akhir</th>
                        <th class="px-6 py-4 bg-gray-50/50 text-xs font-bold text-gray-400 uppercase tracking-widest border-b border-gray-100 text-center">Status</th>
                        <th class="px-6 py-4 bg-gray-50/50 text-xs font-bold text-gray-400 uppercase tracking-widest border-b border-gray-100 text-center">Dokumen</th>
                        <th class="px-6 py-4 bg-gray-50/50 text-xs font-bold text-gray-400 uppercase tracking-widest border-b border-gray-100 text-center">Bimbingan</th>
                        <th class="px-6 py-4 bg-gray-50/50 text-xs font-bold text-gray-400 uppercase tracking-widest border-b border-gray-100 text-center">Aksi</th>
                        <th class="px-6 py-4 bg-gray-50/50 text-xs font-bold text-gray-400 uppercase tracking-widest border-b border-gray-100 rounded-tr-2xl">Waktu Daftar</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($pesertaPPL as $index => $mahasiswa)
                    <tr class="hover:bg-primary-50/30 transition-colors group">
                        <td class="px-6 py-5 text-sm text-gray-400 font-medium italic">{{ $index + 1 }}</td>
                        <td class="px-6 py-5">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center font-bold text-xs border border-emerald-200 group-hover:scale-110 transition-transform">
                                    {{ substr($mahasiswa->nama, 0, 1) }}
                                </div>
                                <div>
                                    <p class="text-sm font-bold text-gray-800">{{ $mahasiswa->nama }}</p>
                                    <p class="text-xs text-gray-400 font-mono">{{ $mahasiswa->nim }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-5">
                            <span class="text-xs font-semibold text-gray-600 px-3 py-1 bg-gray-100 rounded-full border border-gray-200 uppercase tracking-tighter">
                                {{ $mahasiswa->prodi_full }}
                            </span>
                        </td>
                        <td class="px-6 py-5">
                            @php 
                                $sekolah = $mahasiswa->penempatanppl?->lokasippl?->Sekolah 
                                    ?? ($mahasiswa->activeKegiatan?->preferensi_lokasi_id ? \App\Models\LokasiPpl::find($mahasiswa->activeKegiatan->preferensi_lokasi_id)?->Sekolah : null);
                            @endphp
                            @if($sekolah)
                            <div class="flex items-center space-x-2 text-primary-600">
                                <i class="fas fa-school text-xs"></i>
                                <span class="text-sm font-bold">{{ $sekolah }}</span>
                            </div>
                            @else
                            <span class="text-xs font-bold text-amber-500 italic bg-amber-50 px-2 py-1 rounded-lg">Belum Ditentukan</span>
                            @endif
                        </td>
                        @include('admin._kolom_dosen', ['mahasiswa' => $mahasiswa])
                        <td class="px-6 py-5 text-center">
                            @if($mahasiswa->publikasis->isNotEmpty())
                                <a href="{{ $mahasiswa->publikasis->first()->link }}" target="_blank" rel="noopener noreferrer" class="text-emerald-600 hover:text-emerald-800 text-xs font-bold">
                                    <i class="fas fa-link mr-1"></i> Lihat
                                </a>
                            @else
                                <span class="text-xs text-gray-300 italic">Belum Ada</span>
                            @endif
                        </td>
                        <td class="px-6 py-5 text-center">
                            <span class="px-3 py-1 bg-emerald-50 text-emerald-700 rounded-lg text-sm font-semibold border border-emerald-100">
                                {{ $mahasiswa->nilai_akhir }}
                            </span>
                        </td>
                                                <td class="px-6 py-5 text-center">
                            @php $mk = $mahasiswa->activeKegiatan; @endphp
                            @if($mk)
                            <form action="{{ route('admin.kegiatan.status', $mk->id) }}" method="POST" class="inline">
                                @csrf
                                <select name="status_kegiatan" onchange="this.form.submit()"
                                    class="text-xs font-bold rounded-xl border px-2 py-1.5 focus:outline-none cursor-pointer
                                    {{ $mk->status_kegiatan === 'selesai' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : ($mk->status_kegiatan === 'dibatalkan' ? 'bg-red-50 text-red-600 border-red-200' : 'bg-primary-50 text-primary-700 border-primary-200') }}">
                                    <option value="aktif"      {{ $mk->status_kegiatan === 'aktif'      ? 'selected' : '' }}>Berlangsung</option>
                                    <option value="selesai"    {{ $mk->status_kegiatan === 'selesai'    ? 'selected' : '' }}>Selesai</option>
                                    <option value="dibatalkan" {{ $mk->status_kegiatan === 'dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
                                </select>
                            </form>
                            @else
                            <span class="text-xs text-gray-300">-</span>
                            @endif
                        </td>
                                                <td class="px-6 py-5 text-center">
                            @if($mk && ($mk->link_dokumen_1 || $mk->link_dokumen_2 || $mk->link_dokumen_3))
                            <div class="relative inline-block" x-data="{ open: false }">
                                <button @click="open = !open" class="px-3 py-1.5 bg-primary-50 text-primary-600 rounded-lg text-xs font-bold hover:bg-primary-100 transition-colors">
                                    <i class="fas fa-file-alt mr-1"></i>Dok
                                </button>
                                <div x-show="open" @click.away="open = false" x-cloak
                                    class="absolute right-0 mt-1 w-56 bg-white rounded-2xl shadow-xl border border-gray-100 z-50 p-3 space-y-2">
                                    @foreach([['Transkip', $mk->link_dokumen_1],['Surat', $mk->link_dokumen_2],['CV/Ket.', $mk->link_dokumen_3]] as [$lbl, $lnk])
                                    @if($lnk)
                                    <a href="{{ $lnk }}" target="_blank" class="flex items-center justify-between px-3 py-2 bg-slate-50 rounded-xl text-xs font-bold text-gray-700 hover:bg-primary-50 hover:text-primary-700 transition-colors">
                                        <span>{{ $lbl }}</span><i class="fas fa-external-link-alt text-[9px]"></i>
                                    </a>
                                    @endif
                                    @endforeach
                                </div>
                            </div>
                            @else
                            <span class="text-xs text-gray-300">—</span>
                            @endif
                        </td>
                        <td class="px-6 py-5 text-center">
                            <a class="dash-button bg-primary-600 text-white hover:bg-primary-700" href="{{ route('admin.bimbingan.laporan', ['nim' => $mahasiswa->nim, 'kegiatan' => 'PPL', 'ta' => request('ta')]) }}">
                                <i class="fas fa-eye" aria-hidden="true"></i>
                                Lihat Bimbingan
                            </a>
                        </td>
                        <td class="px-6 py-5 text-center">
                            <form action="{{ route('admin.mahasiswa.delete', $mahasiswa->id) }}" method="POST" onsubmit="return confirm('Yakin hapus peserta {{ $mahasiswa->nama }}? Seluruh data jurnal, publikasi, dan penempatan juga akan dihapus.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-500 hover:text-red-700 transition-colors">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </form>
                        </td>
                        <td class="px-6 py-5 text-xs text-gray-400 font-medium">
                            {{ \Carbon\Carbon::parse($mahasiswa->created_at)->translatedFormat('d/m/y H:i') }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        $('#pplTable').DataTable({
            "pageLength": 10,
            "language": {
                "search": "",
                "searchPlaceholder": "Cari peserta...",
                "lengthMenu": "_MENU_ per halaman",
                "paginate": {
                    "previous": "<i class='fas fa-chevron-left text-xs'></i>",
                    "next": "<i class='fas fa-chevron-right text-xs'></i>"
                }
            },
            "dom": '<"flex flex-col sm:flex-row sm:items-center sm:justify-between px-6 py-4 gap-4"lf>rt<"flex flex-col sm:flex-row sm:items-center sm:justify-between px-6 py-4 gap-4"ip>'
        });
    });
</script>
@endsection
