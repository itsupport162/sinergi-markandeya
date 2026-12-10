<a href="{{ route('admindashboard') }}" @if(request()->routeIs('admindashboard')) aria-current="page" @endif class="flex items-center space-x-3 px-4 py-3 rounded-xl {{ request()->routeIs('admindashboard') ? 'bg-primary-50 text-primary-700 font-bold' : 'text-gray-600' }} hover:bg-primary-50 hover:text-primary-600 transition-all duration-200">
    <i class="fas fa-chart-line text-lg"></i>
    <span class="font-medium text-sm">Dashboard</span>
</a>

<a href="{{ route('tahun_akademik.index') }}" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-gray-600 hover:bg-gold-50 hover:text-gold-600 transition-all duration-200">
    <i class="fas fa-calendar-check text-lg"></i>
    <span class="font-medium text-sm">Tahun Akademik</span>
</a>

<a href="{{ route('pengumuman.index') }}" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-gray-600 hover:bg-primary-50 hover:text-primary-600 transition-all duration-200">
    <i class="fas fa-bullhorn text-lg"></i>
    <span class="font-medium text-sm">Pengumuman</span>
</a>

<div class="pt-4 pb-2">
    <p class="px-4 text-[10px] font-bold text-gray-400 uppercase tracking-[0.2em]">Manajemen Peserta</p>
</div>

@php $jumlahNonaktif = \App\Models\Mahasiswa::where('status','nonaktif')->count(); @endphp
<a href="{{ route('admin.mahasiswa.pending') }}" class="flex items-center justify-between px-4 py-3 rounded-xl text-gray-600 hover:bg-gray-50 hover:text-gray-800 transition-all duration-200">
    <div class="flex items-center space-x-3">
        <i class="fas fa-user-cog text-lg"></i>
        <span class="font-medium text-sm">Kelola Akun</span>
    </div>
    @if($jumlahNonaktif > 0)
    <span class="px-2 py-0.5 bg-red-500 text-white text-[10px] font-black rounded-full">{{ $jumlahNonaktif }}</span>
    @endif
</a>

@if(Auth::guard('web')->user()?->canManage('KKN'))
<a href="{{ route('admin.peserta.kkn') }}" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-gray-600 hover:bg-primary-50 hover:text-primary-600 transition-all duration-200">
    <i class="fas fa-users text-lg"></i>
    <span class="font-medium text-sm">Peserta KKN</span>
</a>
@endif
@if(Auth::guard('web')->user()?->canManage('PPL'))
<a href="{{ route('admin.peserta.ppl') }}" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-gray-600 hover:bg-primary-50 hover:text-primary-600 transition-all duration-200">
    <i class="fas fa-user-graduate text-lg"></i>
    <span class="font-medium text-sm">Peserta PPL</span>
</a>
@endif
@if(Auth::guard('web')->user()?->canManage('PKL'))
<a href="{{ route('admin.peserta.pkl') }}" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-gray-600 hover:bg-primary-50 hover:text-primary-600 transition-all duration-200">
    <i class="fas fa-user-tie text-lg"></i>
    <span class="font-medium text-sm">Peserta PKL</span>
</a>
@endif
@if(Auth::guard('web')->user()?->canManage('Magang'))
<a href="{{ route('admin.peserta.magang') }}" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-gray-600 hover:bg-primary-50 hover:text-primary-600 transition-all duration-200">
    <i class="fas fa-briefcase text-lg"></i>
    <span class="font-medium text-sm">Peserta Magang</span>
</a>
@endif

<div class="pt-4 pb-2">
    <p class="px-4 text-[10px] font-bold text-gray-400 uppercase tracking-[0.2em]">Dosen & Lokasi</p>
</div>

<a href="{{ route('dosen.index') }}" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-gray-600 hover:bg-primary-50 hover:text-primary-600 transition-all duration-200">
    <i class="fas fa-chalkboard-teacher text-lg"></i>
    <span class="font-medium text-sm">Data Dosen</span>
</a>

<a href="{{ route('pembimbing_luar.index') }}" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-gray-600 hover:bg-gold-50 hover:text-gold-600 transition-all duration-200">
    <i class="fas fa-user-friends text-lg"></i>
    <span class="font-medium text-sm">Pembimbing Luar</span>
</a>

<details class="panel-nav-group" @if(request()->routeIs('lokasikkn.*', 'lokasippl.*', 'lokasipkl.*', 'lokasimagang.*')) open @endif>
    <summary class="w-full flex items-center justify-between px-4 py-3 rounded-xl text-gray-600 hover:bg-primary-50 hover:text-primary-600 transition-all duration-200">
        <div class="flex items-center space-x-3">
            <i class="fas fa-database text-lg"></i>
            <span class="font-medium text-sm">Master Lokasi</span>
        </div>
        <i class="fas fa-chevron-down text-[10px] transform transition-transform"></i>
    </summary>
    <div class="pl-12 space-y-1 border-l-2 border-gray-50 ml-6">
        @if(Auth::guard('web')->user()?->canManage('KKN'))
        <a href="{{ route('lokasikkn.index') }}" class="block py-2 text-sm text-gray-500 hover:text-primary-600">Lokasi KKN</a>
        @endif
        @if(Auth::guard('web')->user()?->canManage('PPL'))
        <a href="{{ route('lokasippl.index') }}" class="block py-2 text-sm text-gray-500 hover:text-primary-600">Sekolah PPL</a>
        @endif
        @if(Auth::guard('web')->user()?->canManage('PKL'))
        <a href="{{ route('lokasipkl.index') }}" class="block py-2 text-sm text-gray-500 hover:text-primary-600">Instansi PKL</a>
        @endif
        @if(Auth::guard('web')->user()?->canManage('Magang'))
        <a href="{{ route('lokasimagang.index') }}" class="block py-2 text-sm text-gray-500 hover:text-primary-600">Instansi Magang</a>
        @endif
    </div>
</details>

<details class="panel-nav-group" @if(request()->routeIs('assign.lokasi*', 'pengajuanpkl.*', 'pengajuanmagang.*')) open @endif>
    <summary class="w-full flex items-center justify-between px-4 py-3 rounded-xl text-gray-600 hover:bg-primary-50 hover:text-primary-600 transition-all duration-200">
        <div class="flex items-center space-x-3">
            <i class="fas fa-map-marked-alt text-lg"></i>
            <span class="font-medium text-sm">Penempatan Lokasi</span>
        </div>
        <i class="fas fa-chevron-down text-[10px] transform transition-transform"></i>
    </summary>
    <div class="pl-12 space-y-1 border-l-2 border-gray-50 ml-6">
        @if(Auth::guard('web')->user()?->canManage('KKN'))
        <a href="{{ route('assign.lokasikkn') }}" class="block py-2 text-sm text-gray-500 hover:text-primary-600">Penempatan KKN</a>
        @endif
        @if(Auth::guard('web')->user()?->canManage('PPL'))
        <a href="{{ route('assign.lokasippl') }}" class="block py-2 text-sm text-gray-500 hover:text-primary-600">Penempatan PPL</a>
        @endif
        @if(Auth::guard('web')->user()?->canManage('PKL'))
        <a href="{{ route('assign.lokasipkl') }}" class="block py-2 text-sm text-gray-500 hover:text-primary-600">Penempatan PKL</a>
        @endif
        @if(Auth::guard('web')->user()?->canManage('Magang'))
        <a href="{{ route('assign.lokasimagang') }}" class="block py-2 text-sm text-gray-500 hover:text-primary-600">Penempatan Magang</a>
        @endif
        @if(Auth::guard('web')->user()?->canManage('PKL'))
        <a href="{{ route('pengajuanpkl.adminindex') }}" class="block py-2 text-sm text-gray-500 hover:text-primary-600">Persetujuan PKL</a>
        @endif
        @if(Auth::guard('web')->user()?->canManage('Magang'))
        <a href="{{ route('pengajuanmagang.adminindex') }}" class="block py-2 text-sm text-gray-500 hover:text-primary-600">Persetujuan Magang</a>
        @endif
    </div>
</details>

<details class="panel-nav-group" @if(request()->routeIs('assign.dosen*', 'admin.dosen-monev.*')) open @endif>
    <summary class="w-full flex items-center justify-between px-4 py-3 rounded-xl text-gray-600 hover:bg-primary-50 hover:text-primary-600 transition-all duration-200">
        <div class="flex items-center space-x-3">
            <i class="fas fa-user-tie text-lg"></i>
            <span class="font-medium text-sm">Plotting Dosen</span>
        </div>
        <i class="fas fa-chevron-down text-[10px] transform transition-transform"></i>
    </summary>
    <div class="pl-12 space-y-1 border-l-2 border-gray-50 ml-6">
        @if(Auth::guard('web')->user()?->canManage('KKN'))
        <a href="{{ route('assign.dosenkkn') }}" class="block py-2 text-sm text-gray-500 hover:text-primary-600">Plot Dosen KKN</a>
        @endif
        @if(Auth::guard('web')->user()?->canManage('PPL'))
        <a href="{{ route('assign.dosenppl') }}" class="block py-2 text-sm text-gray-500 hover:text-primary-600">Plot Dosen PPL</a>
        @endif
        @if(Auth::guard('web')->user()?->canManage('PKL'))
        <a href="{{ route('assign.dosenpkl') }}" class="block py-2 text-sm text-gray-500 hover:text-primary-600">Plot Dosen PKL</a>
        @endif
        @if(Auth::guard('web')->user()?->canManage('Magang'))
        <a href="{{ route('assign.dosenmagang') }}" class="block py-2 text-sm text-gray-500 hover:text-primary-600">Plot Dosen Magang</a>
        @endif
        <a href="{{ route('assign.dosenpenguji') }}" class="block py-2 text-sm text-gray-500 hover:text-primary-600">Plot Dosen Penguji</a>
        <a href="{{ route('assign.dosenpenilai') }}" class="block py-2 text-sm text-gray-500 hover:text-primary-600">Plot Penilai Publikasi</a>
        <a href="{{ route('admin.dosen-monev.index') }}" class="block py-2 text-sm text-gray-500 hover:text-primary-600 font-semibold text-indigo-600">Plot Dosen Monev</a>
    </div>
</details>

<details class="panel-nav-group" @if(request()->routeIs('assign.pembimbingluar.*')) open @endif>
    <summary class="w-full flex items-center justify-between px-4 py-3 rounded-xl text-gray-600 hover:bg-gold-50 hover:text-gold-600 transition-all duration-200">
        <div class="flex items-center space-x-3">
            <i class="fas fa-user-friends text-lg"></i>
            <span class="font-medium text-sm">Plotting Pemb. Luar</span>
        </div>
        <i class="fas fa-chevron-down text-[10px] transform transition-transform"></i>
    </summary>
    <div class="pl-12 space-y-1 border-l-2 border-gray-50 ml-6">
        @if(Auth::guard('web')->user()?->canManage('KKN'))
        <a href="{{ route('assign.pembimbingluar.kkn') }}" class="block py-2 text-sm text-gray-500 hover:text-gold-600">Plot Pemb. Luar KKN</a>
        @endif
        @if(Auth::guard('web')->user()?->canManage('PPL'))
        <a href="{{ route('assign.pembimbingluar.ppl') }}" class="block py-2 text-sm text-gray-500 hover:text-gold-600">Plot Pemb. Luar PPL</a>
        @endif
        @if(Auth::guard('web')->user()?->canManage('PKL'))
        <a href="{{ route('assign.pembimbingluar.pkl') }}" class="block py-2 text-sm text-gray-500 hover:text-gold-600">Plot Pemb. Luar PKL</a>
        @endif
        @if(Auth::guard('web')->user()?->canManage('Magang'))
        <a href="{{ route('assign.pembimbingluar.magang') }}" class="block py-2 text-sm text-gray-500 hover:text-gold-600">Plot Pemb. Luar Magang</a>
        @endif
    </div>
</details>

<div class="pt-4 pb-2">
    <p class="px-4 text-[10px] font-bold text-gray-400 uppercase tracking-[0.2em]">Monitoring</p>
</div>

<a href="{{ route('admin.bimbingan.dashboard') }}" @if(request()->routeIs('admin.bimbingan.*')) aria-current="page" @endif class="flex items-center space-x-3 px-4 py-3 rounded-xl {{ request()->routeIs('admin.bimbingan.*') ? 'bg-primary-50 text-primary-700 font-bold' : 'text-gray-600' }} hover:bg-primary-50 hover:text-primary-600 transition-all duration-200">
    <i class="fas fa-chalkboard-teacher text-lg"></i>
    <span class="font-medium text-sm">Monitoring Bimbingan</span>
</a>

<a href="{{ route('admin.login-activity.dashboard') }}" @if((request()->routeIs('admin.login-activity.*') && !request()->routeIs('admin.login-activity.dosen-belum-login'))) aria-current="page" @endif class="flex items-center space-x-3 px-4 py-3 rounded-xl {{ (request()->routeIs('admin.login-activity.*') && !request()->routeIs('admin.login-activity.dosen-belum-login')) ? 'bg-primary-50 text-primary-700 font-bold' : 'text-gray-600' }} hover:bg-primary-50 hover:text-primary-600 transition-all duration-200">
    <i class="fas fa-user-check text-lg"></i>
    <span class="font-medium text-sm">Aktivitas Login</span>
</a>

@php
    $perMahasiswa = request()->routeIs('admin.program-kerja.per-mahasiswa', 'admin.program-kerja.per-mahasiswa.detail');
    $programKerjaDashboard = request()->routeIs('admin.program-kerja.*') && ! $perMahasiswa;
@endphp
<a href="{{ route('admin.program-kerja.dashboard') }}" @if($programKerjaDashboard) aria-current="page" @endif class="flex items-center space-x-3 px-4 py-3 rounded-xl {{ $programKerjaDashboard ? 'bg-primary-50 text-primary-700 font-bold' : 'text-gray-600' }} hover:bg-primary-50 hover:text-primary-600 transition-all duration-200">
    <i class="fas fa-tasks text-lg"></i>
    <span class="font-medium text-sm">Program Kerja & Luaran</span>
</a>

<a href="{{ route('admin.program-kerja.per-mahasiswa') }}" @if($perMahasiswa) aria-current="page" @endif class="flex items-center space-x-3 px-4 py-3 rounded-xl {{ $perMahasiswa ? 'bg-primary-50 text-primary-700 font-bold' : 'text-gray-600' }} hover:bg-primary-50 hover:text-primary-600 transition-all duration-200">
    <i class="fas fa-users text-lg" aria-hidden="true"></i>
    <span class="font-medium text-sm">Program Kerja per Mahasiswa</span>
</a>

<a href="{{ route('admin.monev.monitoring') }}" @if(request()->routeIs('admin.monev.*')) aria-current="page" @endif class="flex items-center space-x-3 px-4 py-3 rounded-xl text-gray-600"><i class="fas fa-clipboard-check" aria-hidden="true"></i><span class="font-medium text-sm">Pelaksanaan Monev</span></a>
<a href="{{ route('admin.login-activity.dosen-belum-login') }}" @if(request()->routeIs('admin.login-activity.dosen-belum-login')) aria-current="page" @endif class="flex items-center space-x-3 px-4 py-3 rounded-xl text-gray-600"><i class="fas fa-user-clock" aria-hidden="true"></i><span class="font-medium text-sm">Dosen Tanpa Login</span></a>

<a href="{{ route('admin.activity.index') }}" @if(request()->routeIs('admin.activity.*')) aria-current="page" @endif class="flex items-center space-x-3 px-4 py-3 rounded-xl text-gray-600"><i class="fas fa-history" aria-hidden="true"></i><span class="font-medium text-sm">Log Aktivitas Sistem</span></a>

@if(Auth::guard('web')->user()?->isSuperAdmin())
<div class="pt-4 pb-2">
    <p class="px-4 text-[10px] font-bold text-gray-400 uppercase tracking-[0.2em]">Super Admin & Sistem</p>
</div>
<a href="{{ route('admin.kelola') }}" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-gray-600 hover:bg-gold-50 hover:text-gold-600 transition-all duration-200">
    <i class="fas fa-user-shield text-lg"></i>
    <span class="font-medium text-sm">Kelola Admin</span>
</a>
<a href="{{ route('admin.run-migrate') }}" onclick="return confirm('Jalankan migrasi database sekarang?');" class="flex items-center space-x-3 px-4 py-2.5 rounded-xl text-indigo-600 hover:bg-indigo-50 transition-all duration-200 text-xs font-semibold">
    <i class="fas fa-database text-sm"></i>
    <span>Jalankan Migrasi DB</span>
</a>
<a href="{{ route('admin.clear-cache') }}" class="flex items-center space-x-3 px-4 py-2.5 rounded-xl text-amber-600 hover:bg-amber-50 transition-all duration-200 text-xs font-semibold">
    <i class="fas fa-broom text-sm"></i>
    <span>Bersihkan Cache</span>
</a>
@endif

