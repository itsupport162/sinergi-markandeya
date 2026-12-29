<?php

namespace App\Http\Controllers;

use App\Models\DosenPembimbing;
use App\Models\DosenPenguji;
use App\Models\LokasiKkn;
use App\Models\Notifikasi;
use App\Models\PenempatanKkn;
use App\Models\TahunAkademik;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Penilaian KKN per kelompok (desa). Nilai tetap disimpan per mahasiswa di tabel
 * dosen_pengujis / dosen_pembimbings, sehingga rumus Nilai Akhir tidak berubah.
 */
class NilaiKelompokKknController extends Controller
{
    private const PERAN = [
        'penguji' => [
            'label' => 'Dosen Penguji',
            'model' => DosenPenguji::class,
            'fields' => [
                'nilai_keterlaksanaan' => 'Prog (Pelaksanaan)',
                'nilai_kontribusi' => 'Kont (Kontribusi)',
                'nilai_kerjasama' => 'Tim (Kerjasama)',
                'nilai_kreativitas' => 'Kreat (Kreativitas)',
                'nilai_partisipasi' => 'Etika (Partisipasi)',
            ],
        ],
        'pembimbing' => [
            'label' => 'Dosen Pembimbing',
            'model' => DosenPembimbing::class,
            'fields' => ['nilai' => 'Nilai Pembimbing'],
        ],
    ];

    public function index(Request $request)
    {
        $selectedTA = $this->selectedTA($request);
        $tahunAkademiks = TahunAkademik::orderBy('is_active', 'desc')->orderBy('id', 'desc')->get();

        $daftar = [];
        foreach (self::PERAN as $peran => $config) {
            $rows = $this->assignments($peran, $selectedTA)
                ->with(['mahasiswa.penempatankkn.lokasikkn', 'mahasiswa.activeKegiatan'])
                ->get();
            [$ditempatkan, $tanpaLokasi] = $rows->partition(fn ($row) => $row->mahasiswa->penempatankkn?->lokasikkn);

            $daftar[$peran] = [
                'label' => $config['label'],
                'tanpa_lokasi' => $tanpaLokasi->count(),
                'kelompok' => $ditempatkan
                    ->groupBy(fn ($row) => $row->mahasiswa->penempatankkn->lokasi_kkn_id)
                    ->map(fn ($members) => [
                        'lokasi' => $members->first()->mahasiswa->penempatankkn->lokasikkn,
                        'total' => $members->count(),
                        'dinilai' => $members->whereNotNull('nilai')->count(),
                    ])
                    ->sortBy(fn ($item) => $item['lokasi']->desa)
                    ->values(),
            ];
        }

        return view('dosen.nilai-kelompok.index', compact('daftar', 'tahunAkademiks', 'selectedTA'));
    }

    public function show(Request $request, string $peran, int $lokasi)
    {
        $lokasi = LokasiKkn::findOrFail($lokasi);
        $selectedTA = $this->selectedTA($request);
        $anggota = $this->groupAssignments($peran, $lokasi->id, $selectedTA);
        abort_if($anggota->isEmpty(), 404);

        // Anggota sedesa yang tidak ditugaskan ke dosen ini tidak boleh dinilai di sini.
        $anggotaLain = PenempatanKkn::where('lokasi_kkn_id', $lokasi->id)
            ->when($selectedTA, fn ($q) => $q->where('tahun_akademik', $selectedTA))
            ->whereNotIn('nim', $anggota->pluck('nim'))
            ->count();

        $label = self::PERAN[$peran]['label'];
        $fields = self::PERAN[$peran]['fields'];

        return view('dosen.nilai-kelompok.show', compact('peran', 'label', 'fields', 'lokasi', 'anggota', 'anggotaLain', 'selectedTA'));
    }

    public function simpan(Request $request, string $peran, int $lokasi)
    {
        $lokasi = LokasiKkn::findOrFail($lokasi);
        $selectedTA = $this->selectedTA($request);
        $fields = self::PERAN[$peran]['fields'];

        $rules = ['anggota' => 'required|array', 'anggota.*' => 'array', 'anggota.*.catatan' => 'nullable|string|max:5000'];
        $attributes = ['anggota.*.catatan' => 'Catatan'];
        foreach ($fields as $field => $label) {
            $rules["anggota.*.$field"] = 'nullable|numeric|min:0|max:100';
            $attributes["anggota.*.$field"] = $label;
        }
        $input = $request->validate($rules, [
            'numeric' => ':attribute harus berupa angka.',
            'min' => ':attribute minimal 0.',
            'max' => ':attribute melebihi batas maksimal :max.',
        ], $attributes)['anggota'];

        $anggota = $this->groupAssignments($peran, $lokasi->id, $selectedTA)->keyBy('id');
        abort_if(array_diff(array_keys($input), $anggota->keys()->all()) !== [], 403, 'Ada mahasiswa yang bukan tugas penilaian Anda pada kelompok ini.');

        $updates = [];
        $errors = [];
        foreach ($input as $id => $row) {
            $tugas = $anggota[$id];
            $scores = array_map(fn ($field) => $row[$field] ?? null, array_combine(array_keys($fields), array_keys($fields)));
            $terisi = count(array_filter($scores, fn ($value) => $value !== null));
            $catatan = $row['catatan'] ?? null;

            if ($terisi === 0) {
                // Baris kosong dilewati agar dosen dapat menilai kelompok secara bertahap.
                $pernahDiisi = collect(array_keys($fields))->contains(fn ($field) => $tugas->$field !== null);
                if ($pernahDiisi || ($peran === 'penguji' && $catatan !== null && $catatan !== $tugas->catatan)) {
                    $errors["anggota.$id"] = "Nilai {$tugas->mahasiswa->nama} belum diisi.";
                }
                continue;
            }
            if ($terisi < count($fields)) {
                $errors["anggota.$id"] = "Semua aspek nilai {$tugas->mahasiswa->nama} harus diisi.";
                continue;
            }

            $data = $scores;
            if ($peran === 'penguji') {
                $data['nilai'] = round(array_sum($scores) / count($scores), 1);
                $data['catatan'] = $catatan;
            }
            if ($this->berubah($tugas, $data)) {
                $updates[] = [$tugas, $data];
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $dosen = Auth::guard('dosen')->user();
        DB::transaction(function () use ($updates, $peran, $dosen) {
            foreach ($updates as [$assignment, $data]) {
                $assignment->update($data);
                if ($peran === 'penguji') {
                    Notifikasi::kirim(
                        $assignment->nim,
                        'Nilai & Catatan Revisi Ujian',
                        "Dosen Penguji ({$dosen->nama}) telah menginput/memperbarui nilai dan catatan revisi ujian akhir Anda.",
                        'info'
                    );
                }
            }
        });

        $jumlah = count($updates);

        return redirect()
            ->route('dosen.nilai-kelompok.show', ['peran' => $peran, 'lokasi' => $lokasi->id, 'tahun_akademik' => $selectedTA ?? ''])
            ->with('success', $jumlah ? "Nilai {$jumlah} anggota kelompok Desa {$lokasi->desa} berhasil disimpan!" : 'Tidak ada perubahan nilai.');
    }

    private function selectedTA(Request $request): ?string
    {
        if ($request->has('tahun_akademik')) {
            return $request->input('tahun_akademik') ?: null;
        }
        $active = TahunAkademik::active();

        return $active ? $active->tahun.' '.$active->semester : null;
    }

    private function assignments(string $peran, ?string $selectedTA): Builder
    {
        return self::PERAN[$peran]['model']::query()
            ->whereIn('nidn', Auth::guard('dosen')->user()->getAllNidns())
            ->whereHas('mahasiswa', fn ($q) => $q->withKegiatanAndTA('KKN', $selectedTA));
    }

    private function groupAssignments(string $peran, int $lokasiId, ?string $selectedTA)
    {
        return $this->assignments($peran, $selectedTA)
            ->whereHas('mahasiswa.penempatankkn', fn ($q) => $q->where('lokasi_kkn_id', $lokasiId))
            ->with('mahasiswa.penempatankkn')
            ->get()
            ->sortBy(fn ($row) => $row->mahasiswa->nama)
            ->values();
    }

    private function berubah($assignment, array $data): bool
    {
        foreach ($data as $field => $value) {
            $lama = $assignment->$field;
            $sama = is_numeric($lama) && is_numeric($value) ? (float) $lama === (float) $value : $lama === $value;
            if (! $sama) {
                return true;
            }
        }

        return false;
    }
}
