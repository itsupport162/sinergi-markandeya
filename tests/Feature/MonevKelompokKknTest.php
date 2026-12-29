<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\DosenMonev;
use App\Models\DosenMonevTahap;
use App\Models\LokasiKkn;
use App\Models\Mahasiswa;
use App\Models\MahasiswaKegiatan;
use App\Models\Notifikasi;
use App\Models\PenempatanKkn;
use Tests\Support\WorkflowTestCase;

class MonevKelompokKknTest extends WorkflowTestCase
{
    private const TA = '2026/2027 Ganjil';

    private LokasiKkn $lokasi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->lokasi = LokasiKkn::create(['desa' => 'Manukaya']);
        $this->actingAs(Dosen::create(['nidn' => '99', 'nama' => 'Dosen Satu', 'password' => 'password']), 'dosen');
    }

    private function monev(string $nim, string $nidn = '99', string $ta = self::TA, bool $ditempatkan = true): DosenMonev
    {
        Mahasiswa::create(['nim' => $nim, 'nama' => 'Mahasiswa '.$nim, 'status' => 'aktif', 'kegiatan' => 'KKN', 'tahun_akademik' => $ta]);
        MahasiswaKegiatan::create(['nim' => $nim, 'kegiatan' => 'KKN', 'tahun_akademik' => $ta, 'is_active' => true]);
        if ($ditempatkan) {
            PenempatanKkn::create(['nim' => $nim, 'tahun_akademik' => $ta, 'lokasi_kkn_id' => $this->lokasi->id]);
        }

        return DosenMonev::create(['nim' => $nim, 'nidn' => $nidn, 'monev_type' => 'individu', 'kegiatan' => 'kkn']);
    }

    private function simpan(array $anggota, int $tahap = 1)
    {
        return $this->post(route('dosen.program-kerja.monev-kelompok.simpan', $this->lokasi->id), [
            'tahap_ke' => $tahap, 'tahun_akademik' => self::TA, 'anggota' => $anggota,
        ]);
    }

    private function halaman(int $tahap = 1)
    {
        return $this->get(route('dosen.program-kerja.monev-kelompok', ['lokasi' => $this->lokasi->id, 'tahun_akademik' => self::TA, 'tahap' => $tahap]));
    }

    public function test_dosen_mengisi_tiga_tahap_untuk_satu_desa(): void
    {
        [$a, $b, $c] = [$this->monev('1001'), $this->monev('1002'), $this->monev('1003')];
        $this->get(route('dosen.program-kerja.monev-dashboard'))->assertOk()->assertSee('Desa Manukaya')->assertSee('0 dari 3');
        $this->halaman()->assertOk()->assertSee('Mahasiswa 1001')->assertSee('Mahasiswa 1003');

        $kosong = ['nilai' => '', 'catatan' => '', 'tanggal_monev' => '', 'link_monev' => ''];
        $isian = [
            $a->id => ['nilai' => '80', 'catatan' => "Baik\r\nLanjutkan", 'tanggal_monev' => '2026-12-01'] + $kosong,
            $b->id => ['nilai' => '90.5', 'catatan' => 'Sangat baik'] + $kosong,
            $c->id => $kosong,
        ];
        $this->simpan($isian)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertEquals(80, $a->fresh()->getTahap(1)->nilai);
        $this->assertSame('2026-12-01', $a->fresh()->getTahap(1)->tanggal_monev->format('Y-m-d'));
        $this->assertEquals(90.5, $b->fresh()->getTahap(1)->nilai);
        $this->assertSame(now()->toDateString(), $b->fresh()->getTahap(1)->tanggal_monev->format('Y-m-d'));
        $this->assertFalse($c->fresh()->getTahap(1)->exists);
        $this->assertSame(2, Notifikasi::count());

        // Menyimpan ulang tanpa perubahan tidak mengirim notifikasi lagi.
        $this->simpan($isian)->assertSessionHas('success', 'Tidak ada perubahan yang disimpan.');
        $this->assertSame(2, Notifikasi::count());

        foreach ([2 => 90, 3 => 100] as $tahap => $nilai) {
            $this->simpan([$a->id => ['nilai' => $nilai] + $kosong], $tahap)->assertSessionHasNoErrors();
        }
        $this->assertSame([1 => true, 2 => true, 3 => true], $a->fresh()->recordedStages());
        $this->assertEquals(90, $a->fresh()->nilai);
        $this->assertSame("Baik\r\nLanjutkan", $a->fresh()->catatan);
        $this->halaman(3)->assertOk()->assertSee('Tahap Akhir, 1 dari 3');
    }

    public function test_isian_tidak_valid_membatalkan_seluruh_penyimpanan(): void
    {
        [$a, $b] = [$this->monev('1001'), $this->monev('1002')];
        DosenMonevTahap::create(['dosen_monev_id' => $b->id, 'tahap_ke' => 1, 'nilai' => 75, 'tanggal_monev' => '2026-12-01']);

        $this->simpan([$a->id => ['nilai' => 80], $b->id => ['nilai' => '', 'catatan' => 'x']])->assertSessionHasErrors("anggota.{$b->id}.nilai");
        $this->simpan([$a->id => ['nilai' => 101]])->assertSessionHasErrors("anggota.{$a->id}.nilai");
        $this->simpan([$a->id => ['tanggal_monev' => '2026-12-01']])->assertSessionHasErrors("anggota.{$a->id}.catatan");
        $this->simpan([$a->id => ['nilai' => 80]], 4)->assertSessionHasErrors('tahap_ke');

        $this->assertFalse($a->fresh()->getTahap(1)->exists);
        $this->assertEquals(75, $b->fresh()->getTahap(1)->nilai);
        $this->assertSame(0, Notifikasi::count());
    }

    public function test_hanya_penugasan_sendiri_pada_periode_yang_dipilih(): void
    {
        $saya = $this->monev('1001');
        $lain = $this->monev('1002', '88');
        $periodeLama = $this->monev('1003', '99', '2025/2026 Genap');
        $this->monev('1004', '99', self::TA, false);

        $this->halaman()->assertOk()->assertSee('Mahasiswa 1001')->assertDontSee('Mahasiswa 1002')->assertDontSee('Mahasiswa 1003')->assertDontSee('Mahasiswa 1004');
        foreach ([$lain, $periodeLama] as $bukanAnggota) {
            $this->simpan([$saya->id => ['nilai' => 80], $bukanAnggota->id => ['nilai' => 80]])->assertForbidden();
        }
        $this->assertFalse($saya->fresh()->getTahap(1)->exists);
        $this->get(route('dosen.program-kerja.monev-dashboard'))->assertSee('2025/2026 Genap')->assertSee('1 penugasan KKN belum masuk desa');
    }
}
