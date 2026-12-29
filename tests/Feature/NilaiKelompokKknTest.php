<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\DosenPembimbing;
use App\Models\DosenPenguji;
use App\Models\LokasiKkn;
use App\Models\Mahasiswa;
use App\Models\MahasiswaKegiatan;
use App\Models\Notifikasi;
use App\Models\PenempatanKkn;
use Tests\Support\WorkflowTestCase;

class NilaiKelompokKknTest extends WorkflowTestCase
{
    private const TA = '2026/2027 Ganjil';

    private Dosen $dosen;

    private LokasiKkn $lokasi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dosen = Dosen::create(['nidn' => '99', 'nama' => 'Dosen Satu', 'password' => 'password']);
        $this->lokasi = LokasiKkn::create(['desa' => 'Manukaya']);
    }

    private function mahasiswa(string $nim): Mahasiswa
    {
        $mahasiswa = Mahasiswa::create(['nim' => $nim, 'nama' => 'Mahasiswa '.$nim, 'status' => 'aktif', 'kegiatan' => 'KKN', 'tahun_akademik' => self::TA]);
        MahasiswaKegiatan::create(['nim' => $nim, 'kegiatan' => 'KKN', 'tahun_akademik' => self::TA, 'is_active' => true]);
        PenempatanKkn::create(['nim' => $nim, 'tahun_akademik' => self::TA, 'lokasi_kkn_id' => $this->lokasi->id]);

        return $mahasiswa;
    }

    private function penguji(string $nim, string $nidn = '99'): DosenPenguji
    {
        $this->mahasiswa($nim);

        return DosenPenguji::create(['nim' => $nim, 'nidn' => $nidn]);
    }

    private function aspek(int $nilai): array
    {
        return array_fill_keys(['nilai_keterlaksanaan', 'nilai_kontribusi', 'nilai_kerjasama', 'nilai_kreativitas', 'nilai_partisipasi'], $nilai);
    }

    private function url(string $aksi, string $peran = 'penguji'): string
    {
        return route('dosen.nilai-kelompok.'.$aksi, ['peran' => $peran, 'lokasi' => $this->lokasi->id]);
    }

    public function test_penguji_menilai_kelompok_dengan_nilai_individu_berbeda(): void
    {
        $a = $this->penguji('1001');
        $b = $this->penguji('1002');
        $c = $this->penguji('1003');

        $this->actingAs($this->dosen, 'dosen')->get(route('dosen.nilai-kelompok.index'))->assertOk()->assertSee('Desa Manukaya')->assertSee('0 dari 3');
        $this->get($this->url('show'))->assertOk()->assertSee('Mahasiswa 1001')->assertSee('Mahasiswa 1002');
        $payload = ['anggota' => [
            $a->id => $this->aspek(80),
            $b->id => ['nilai_kontribusi' => 90] + $this->aspek(80),
            $c->id => array_fill_keys(array_keys($this->aspek(0)), ''),
        ]];
        $this->post($this->url('simpan'), $payload)->assertRedirect()->assertSessionHas('success');

        $this->assertEquals(80, $a->fresh()->nilai);
        $this->assertEquals(82, $b->fresh()->nilai);
        $this->assertNull($c->fresh()->nilai);
        $this->assertSame(2, Notifikasi::count());

        // Menyimpan ulang tanpa perubahan tidak mengirim notifikasi lagi.
        $this->post($this->url('simpan'), $payload)->assertRedirect();
        $this->assertSame(2, Notifikasi::count());
    }

    public function test_nilai_tidak_lengkap_membatalkan_seluruh_penyimpanan(): void
    {
        $a = $this->penguji('1001');
        $b = $this->penguji('1002');

        $this->actingAs($this->dosen, 'dosen')->post($this->url('simpan'), ['anggota' => [
            $a->id => $this->aspek(80), $b->id => ['nilai_kontribusi' => 90],
        ]])->assertSessionHasErrors("anggota.{$b->id}");
        $this->assertNull($a->fresh()->nilai);

        $this->post($this->url('simpan'), ['anggota' => [$a->id => $this->aspek(101)]])->assertSessionHasErrors();
        $this->assertNull($a->fresh()->nilai);
    }

    public function test_dosen_tidak_dapat_menilai_anggota_milik_penguji_lain(): void
    {
        $milikSaya = $this->penguji('1001');
        $milikLain = $this->penguji('1002', '88');

        $this->actingAs($this->dosen, 'dosen')->get($this->url('show'))->assertOk()->assertDontSee('Mahasiswa 1002');
        $this->post($this->url('simpan'), ['anggota' => [
            $milikSaya->id => $this->aspek(80), $milikLain->id => $this->aspek(80),
        ]])->assertForbidden();
        $this->assertNull($milikSaya->fresh()->nilai);
        $this->assertNull($milikLain->fresh()->nilai);
        $this->get($this->url('show', 'pembimbing'))->assertNotFound();
    }

    public function test_pembimbing_menilai_kelompok_dengan_satu_nilai(): void
    {
        $this->mahasiswa('1001');
        $tugas = DosenPembimbing::create(['nim' => '1001', 'nidn' => '99']);

        $this->actingAs($this->dosen, 'dosen')->get($this->url('show', 'pembimbing'))->assertOk();
        $this->post($this->url('simpan', 'pembimbing'), ['anggota' => [$tugas->id => ['nilai' => 87.5]]])->assertRedirect()->assertSessionHas('success');
        $this->assertEquals(87.5, $tugas->fresh()->nilai);
    }
}
