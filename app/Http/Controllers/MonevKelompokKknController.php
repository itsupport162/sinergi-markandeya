<?php

namespace App\Http\Controllers;

use App\Models\LokasiKkn;
use App\Models\Notifikasi;
use App\Services\MonevDesaKkn;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pengisian Monev KKN untuk seluruh anggota satu desa sekaligus.
 * Data tetap disimpan pada penugasan Monev individu tiap mahasiswa.
 */
class MonevKelompokKknController extends Controller
{
    private const TAHAP = [1 => 'Tahap Awal', 2 => 'Tahap Progres', 3 => 'Tahap Akhir'];

    public function show(Request $request, MonevDesaKkn $monevDesa, int $lokasi)
    {
        $lokasi = LokasiKkn::findOrFail($lokasi);
        $tahunAkademik = (string) $request->query('tahun_akademik', '');
        $anggota = $monevDesa->anggota(Auth::guard('dosen')->user()->getAllNidns(), $lokasi->id, $tahunAkademik);
        abort_if($anggota->isEmpty(), 404);

        $tahapKe = (int) $request->query('tahap', 1);
        if (! isset(self::TAHAP[$tahapKe])) {
            $tahapKe = 1;
        }
        $daftarTahap = self::TAHAP;
        $terisi = $monevDesa->daftarDesa($anggota)->first()['tahap'];

        return view('dosen.program-kerja.monev-kelompok', compact('lokasi', 'tahunAkademik', 'anggota', 'tahapKe', 'daftarTahap', 'terisi'));
    }

    public function simpan(Request $request, MonevDesaKkn $monevDesa, int $lokasi)
    {
        $lokasi = LokasiKkn::findOrFail($lokasi);
        $input = $request->validate([
            'tahap_ke' => 'required|integer|in:1,2,3',
            'tahun_akademik' => 'nullable|string|max:255',
            'anggota' => 'required|array',
            'anggota.*' => 'array',
            'anggota.*.nilai' => 'nullable|numeric|min:0|max:100',
            'anggota.*.catatan' => 'nullable|string|max:5000',
            'anggota.*.tanggal_monev' => 'nullable|date',
            'anggota.*.link_monev' => 'nullable|url|max:1000',
        ], [
            'anggota.*.nilai.numeric' => 'Nilai harus berupa angka.',
            'anggota.*.nilai.min' => 'Nilai minimal adalah 0.',
            'anggota.*.nilai.max' => 'Nilai maksimal adalah 100.',
            'anggota.*.catatan.max' => 'Catatan maksimal 5000 karakter.',
            'anggota.*.tanggal_monev.date' => 'Tanggal Monev tidak valid.',
            'anggota.*.link_monev.url' => 'Tautan dokumentasi harus berupa URL yang valid (diawali https://).',
        ]);
        $tahapKe = (int) $input['tahap_ke'];
        $tahunAkademik = (string) ($input['tahun_akademik'] ?? '');

        $dosen = Auth::guard('dosen')->user();
        $anggota = $monevDesa->anggota($dosen->getAllNidns(), $lokasi->id, $tahunAkademik)
            ->keyBy(fn ($item) => $item['monev']->id);
        abort_if(array_diff(array_keys($input['anggota']), $anggota->keys()->all()) !== [], 403, 'Ada mahasiswa yang bukan tugas Monev Anda pada desa ini.');

        $updates = [];
        $errors = [];
        foreach ($input['anggota'] as $id => $row) {
            $item = $anggota[$id];
            $nama = $item['mahasiswa']->nama;
            $tahap = $item['monev']->getTahap($tahapKe);
            $lama = [
                'nilai' => $tahap->nilai,
                'catatan' => $tahap->catatan,
                'tanggal_monev' => $tahap->tanggal_monev?->format('Y-m-d'),
                'link_monev' => $tahap->link_monev,
            ];
            $baru = [
                'nilai' => isset($row['nilai']) ? (float) $row['nilai'] : null,
                'catatan' => $row['catatan'] ?? null,
                'tanggal_monev' => isset($row['tanggal_monev']) ? date('Y-m-d', strtotime($row['tanggal_monev'])) : $lama['tanggal_monev'],
                'link_monev' => $row['link_monev'] ?? null,
            ];

            // Baris yang tidak diubah (termasuk yang masih kosong) dilewati.
            if ($this->sama($lama, $baru)) {
                continue;
            }
            if ($lama['nilai'] !== null && $baru['nilai'] === null) {
                $errors["anggota.$id.nilai"] = "Nilai {$nama} yang sudah tersimpan tidak bisa dikosongkan.";
            } elseif ($baru['nilai'] === null && $baru['catatan'] === null && $baru['link_monev'] === null) {
                $errors["anggota.$id.catatan"] = "Isi nilai, catatan, atau tautan untuk {$nama}, atau kosongkan tanggalnya.";
            } else {
                $updates[] = [$item, $baru];
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $label = "Monev {$tahapKe} (".self::TAHAP[$tahapKe].')';
        DB::transaction(function () use ($updates, $tahapKe, $label, $dosen) {
            foreach ($updates as [$item, $data]) {
                $item['monev']->simpanTahap($tahapKe, $data);
                Notifikasi::kirim(
                    $item['mahasiswa']->nim,
                    "Hasil {$label}",
                    "Dosen Monev ({$dosen->nama}) telah memperbarui catatan & dokumentasi hasil {$label}.",
                    'info'
                );
            }
        });

        $jumlah = count($updates);

        return redirect()
            ->route('dosen.program-kerja.monev-kelompok', ['lokasi' => $lokasi->id, 'tahun_akademik' => $tahunAkademik, 'tahap' => $tahapKe])
            ->with('success', $jumlah ? "{$label} untuk {$jumlah} anggota Desa {$lokasi->desa} berhasil disimpan!" : 'Tidak ada perubahan yang disimpan.');
    }

    private function sama(array $lama, array $baru): bool
    {
        // Browser mengirim baris baru textarea sebagai CRLF.
        $teks = fn ($nilai) => trim(str_replace("\r\n", "\n", (string) $nilai));

        return $lama['nilai'] === $baru['nilai']
            && $teks($lama['catatan']) === $teks($baru['catatan'])
            && $lama['tanggal_monev'] === $baru['tanggal_monev']
            && $teks($lama['link_monev']) === $teks($baru['link_monev']);
    }
}
