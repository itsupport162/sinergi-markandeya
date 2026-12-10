<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IndividuProgramKerja;
use App\Models\IndividuLuaran;
use App\Models\Mahasiswa;
use Illuminate\Http\Request;

class ProgramKerjaMonitoringController extends Controller
{
    public function dashboard()
    {
        $totalProgram = IndividuProgramKerja::count();
        $totalMahasiswa = Mahasiswa::count();
        $mahasiswaDenganProgram = IndividuProgramKerja::distinct('nim')->count('nim');
        $mahasiswaTanpaProgram = max(0, $totalMahasiswa - $mahasiswaDenganProgram);

        $statistikStatus = [
            'rencana' => IndividuProgramKerja::where('status', 'rencana')->count(),
            'sedang_berjalan' => IndividuProgramKerja::where('status', 'sedang_berjalan')->count(),
            'selesai' => IndividuProgramKerja::where('status', 'selesai')->count(),
            'tunda' => IndividuProgramKerja::where('status', 'tunda')->count(),
        ];

        $recentPrograms = IndividuProgramKerja::with('mahasiswa')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return view('admin.program-kerja.dashboard', compact(
            'totalProgram',
            'totalMahasiswa',
            'mahasiswaDenganProgram',
            'mahasiswaTanpaProgram',
            'statistikStatus',
            'recentPrograms'
        ));
    }

    public function mahasiswaTanpaProgram()
    {
        $mahasiswaTanpaProgram = Mahasiswa::whereNotIn('nim', IndividuProgramKerja::distinct('nim')->pluck('nim'))
            ->orderBy('nama', 'asc')
            ->paginate(20);

        return view('admin.program-kerja.mahasiswa-tanpa-program', compact('mahasiswaTanpaProgram'));
    }

    public function perMahasiswa(Request $request)
    {
        $search = $request->query('q', '');
        $search = is_string($search) ? trim($search) : '';
        $daftarMahasiswa = Mahasiswa::withCount('programKerjaIndividu')
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('nama', 'like', "%{$search}%")
                ->orWhere('nim', 'like', "%{$search}%")))
            ->orderBy('nama')
            ->orderBy('id')
            ->paginate(20)
            ->appends(['q' => $search]);

        return view('admin.program-kerja.per-mahasiswa', compact('daftarMahasiswa', 'search'));
    }

    public function detailMahasiswa($mahasiswa)
    {
        return $this->detailPerMahasiswa(
            Mahasiswa::where('nim', $mahasiswa)->orWhere('id', $mahasiswa)->firstOrFail()
        );
    }

    public function detailPerMahasiswa(Mahasiswa $mahasiswa)
    {
        $programs = $mahasiswa->programKerjaIndividu()
            ->with(['luarans', 'dosenMonev.dosen'])
            ->orderBy('created_at', 'desc')
            ->get();

        $luarans = IndividuLuaran::whereIn('individu_program_kerja_id', $programs->pluck('id'))
            ->with('programKerja')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('admin.program-kerja.detail-mahasiswa', compact('mahasiswa', 'programs', 'luarans'));
    }

    public function semuaProgram(Request $request)
    {
        if ($request->boolean('cetak')) {
            $programs = IndividuProgramKerja::with('mahasiswa')->latest()->get();
            return view('reports.program-kerja', compact('programs'));
        }

        $programs = IndividuProgramKerja::with('mahasiswa')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('admin.program-kerja.semua-program', compact('programs'));
    }

    public function semuaLuaran(Request $request)
    {
        if ($request->boolean('cetak')) {
            $luarans = IndividuLuaran::with('programKerja.mahasiswa')->latest()->get();
            return view('reports.luaran', compact('luarans'));
        }

        $luarans = IndividuLuaran::with('programKerja.mahasiswa')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('admin.program-kerja.semua-luaran', compact('luarans'));
    }
}
