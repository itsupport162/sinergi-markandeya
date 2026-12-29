<a href="{{ route('dosen.dashboard') }}" @if(request()->routeIs('dosen.dashboard')) aria-current="page" @endif class="flex items-center space-x-3 px-4 py-3 rounded-xl text-gray-600 hover:bg-primary-50 hover:text-primary-600 transition-all duration-200">
    <i class="fas fa-home text-lg"></i>
    <span class="font-medium text-sm">Beranda</span>
</a>

<div class="pt-4 pb-2">
    <p class="px-4 text-[10px] font-bold text-gray-400 uppercase tracking-[0.2em]">Bimbingan</p>
</div>

<a href="{{ route('dosen.bimbingan') }}" @if(request()->routeIs('dosen.bimbingan', 'dosen.mahasiswa.*', 'dosen.bimbingan.*')) aria-current="page" @endif class="flex items-center space-x-3 px-4 py-3 rounded-xl text-gray-600 hover:bg-primary-50 hover:text-primary-600 transition-all duration-200">
    <i class="fas fa-users text-lg"></i>
    <span class="font-medium text-sm">Mahasiswa Bimbingan</span>
</a>

<div class="pt-4 pb-2">
    <p class="px-4 text-[10px] font-bold text-gray-400 uppercase tracking-[0.2em]">Pengujian</p>
</div>

<a href="{{ route('dosen.ujian.index') }}" @if(request()->routeIs('dosen.ujian.*')) aria-current="page" @endif class="flex items-center space-x-3 px-4 py-3 rounded-xl text-gray-600 hover:bg-primary-50 hover:text-primary-600 transition-all duration-200">
    <i class="fas fa-gavel text-lg"></i>
    <span class="font-medium text-sm">Mahasiswa Ujian</span>
</a>

<a href="{{ route('dosen.nilai-kelompok.index') }}" @if(request()->routeIs('dosen.nilai-kelompok.*')) aria-current="page" @endif class="flex items-center space-x-3 px-4 py-3 rounded-xl text-gray-600 hover:bg-primary-50 hover:text-primary-600 transition-all duration-200">
    <i class="fas fa-users text-lg"></i>
    <span class="font-medium text-sm">Nilai Kelompok KKN</span>
</a>

<div class="pt-4 pb-2">
    <p class="px-4 text-[10px] font-bold text-gray-400 uppercase tracking-[0.2em]">Publikasi & Diseminasi</p>
</div>

<a href="{{ route('dosen.publikasi.index') }}" @if(request()->routeIs('dosen.publikasi.*')) aria-current="page" @endif class="flex items-center space-x-3 px-4 py-3 rounded-xl text-gray-600 hover:bg-primary-50 hover:text-primary-600 transition-all duration-200">
    <i class="fas fa-book-reader text-lg"></i>
    <span class="font-medium text-sm">Penilaian Publikasi</span>
</a>

<div class="pt-4 pb-2">
    <p class="px-4 text-[10px] font-bold text-gray-400 uppercase tracking-[0.2em]">Program Kerja & Monev</p>
</div>

<a href="{{ route('dosen.program-kerja.dashboard') }}" @if(request()->routeIs('dosen.program-kerja.*') && !request()->routeIs('dosen.program-kerja.monev*')) aria-current="page" @endif class="flex items-center space-x-3 px-4 py-3 rounded-xl text-gray-600 hover:bg-primary-50 hover:text-primary-600 transition-all duration-200">
    <i class="fas fa-tasks text-lg"></i>
    <span class="font-medium text-sm">Program Kerja Bimbingan</span>
</a>

@php
    $dosenMonevCount = 0;
    if (Auth::guard('dosen')->check()) {
        $curUser = Auth::guard('dosen')->user();
        $nidns = method_exists($curUser, 'getAllNidns') ? $curUser->getAllNidns() : [$curUser->nidn];
        $dosenMonevCount = \App\Models\DosenMonev::whereIn('nidn', $nidns)->count();
    }
@endphp

<a href="{{ route('dosen.program-kerja.monev-dashboard') }}" @if(request()->routeIs('dosen.program-kerja.monev*')) aria-current="page" @endif class="flex items-center justify-between px-4 py-3 rounded-xl text-gray-600 hover:bg-primary-50 hover:text-primary-600 transition-all duration-200">
    <div class="flex items-center space-x-3">
        <i class="fas fa-clipboard-check text-lg text-indigo-600"></i>
        <span class="font-medium text-sm">Monev Program Kerja</span>
    </div>
    @if($dosenMonevCount > 0)
        <span class="px-2 py-0.5 bg-indigo-50 text-indigo-700 text-xs font-bold rounded-full border border-indigo-200">
            {{ $dosenMonevCount }}
        </span>
    @endif
</a>

