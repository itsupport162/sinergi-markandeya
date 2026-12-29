<?php

namespace App\Services;

use App\Models\DosenMonev;
use Illuminate\Support\Collection;

/**
 * Mengelompokkan penugasan Monev individu KKN milik seorang dosen per desa dan periode.
 */
class MonevDesaKkn
{
    /** Setiap item: ['monev', 'mahasiswa', 'penempatan' (null bila belum ditempatkan)]. */
    public function penugasan(array $nidns): Collection
    {
        return DosenMonev::whereIn('nidn', $nidns)->where('monev_type', 'individu')
            ->with([
                'tahaps', 'mahasiswa.activeKegiatan', 'mahasiswa.penempatankkn.lokasikkn',
                'individuProgram.mahasiswa.activeKegiatan', 'individuProgram.mahasiswa.penempatankkn.lokasikkn',
            ])->orderBy('id')->get()
            ->map(function (DosenMonev $monev) {
                $mahasiswa = $monev->mahasiswa ?? $monev->individuProgram?->mahasiswa;
                $kegiatan = strtolower($monev->kegiatan ?: ($monev->individuProgram?->kategori ?: $mahasiswa?->kegiatan ?? ''));
                if (! $mahasiswa || $kegiatan !== 'kkn') {
                    return null;
                }
                $penempatan = $mahasiswa->penempatankkn;

                return ['monev' => $monev, 'mahasiswa' => $mahasiswa, 'penempatan' => $penempatan?->lokasikkn ? $penempatan : null];
            })->filter()->values();
    }

    public function daftarDesa(Collection $penugasan): Collection
    {
        return $penugasan->filter(fn ($item) => $item['penempatan'])
            ->groupBy(fn ($item) => $item['penempatan']->lokasi_kkn_id.'|'.$item['penempatan']->tahun_akademik)
            ->map(function ($anggota) {
                $tahap = $anggota->map(fn ($item) => $item['monev']->recordedStages());

                return [
                    'lokasi' => $anggota->first()['penempatan']->lokasikkn,
                    'tahun_akademik' => $anggota->first()['penempatan']->tahun_akademik,
                    'total' => $anggota->count(),
                    'tahap' => collect([1, 2, 3])->mapWithKeys(fn ($ke) => [$ke => $tahap->filter(fn ($stages) => $stages[$ke])->count()])->all(),
                ];
            })->sortBy(fn ($desa) => $desa['lokasi']->desa)->values();
    }

    public function anggota(array $nidns, int $lokasiId, string $tahunAkademik): Collection
    {
        return $this->penugasan($nidns)
            ->filter(fn ($item) => $item['penempatan']
                && (int) $item['penempatan']->lokasi_kkn_id === $lokasiId
                && (string) $item['penempatan']->tahun_akademik === $tahunAkademik)
            ->sortBy(fn ($item) => $item['mahasiswa']->nama)->values();
    }
}
