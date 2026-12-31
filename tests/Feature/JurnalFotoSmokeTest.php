<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class JurnalFotoSmokeTest extends TestCase
{
    public function test_alur_jurnal_foto(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $siswa = User::findOrFail(2);
        $admin = User::findOrFail(1);

        $this->actingAs($siswa)->get('/portal/jurnal')
            ->assertOk()
            ->assertSee('kalSel')
            ->assertSee('f_foto')
            ->assertSee('modalFoto')
            ->assertSee('data-lihat-foto', false)
            ->assertSee('gambarFotoLengkap')
            ->assertSee('fotoPetunjuk');

        $tanggal = '2026-11-17';
        \DB::table('jurnal')->where('id_siswa', $siswa->id_siswa)->where('tanggal', $tanggal)->delete();

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        $res = $this->actingAs($siswa)->post('/portal/jurnal', [
            'tanggal' => $tanggal,
            'kegiatan' => 'Membantu administrasi di kantor dan mengambil foto kegiatan.',
            'foto' => UploadedFile::fake()->createWithContent('kegiatan.png', $png),
        ]);
        $res->assertOk()->assertJson(['success' => true]);
        $baris = $res->json('baris');
        $this->assertNotNull($baris['foto']);
        $namaFile = basename(parse_url($baris['foto'], PHP_URL_PATH));
        $this->assertFileExists(public_path('foto-jurnal/' . $namaFile));

        $this->actingAs($siswa)->get('/portal/jurnal')
            ->assertOk()
            ->assertSee($namaFile);

        $this->actingAs($admin)->get('/pemantauan?tab=jurnal&bulan=2026-11')
            ->assertOk()
            ->assertSee('jpSel')
            ->assertSee($namaFile);

        $res2 = $this->actingAs($siswa)->patch('/portal/jurnal/' . $baris['id_jurnal'], [
            'kegiatan' => 'Memperbarui kegiatan harian magang.',
            'foto' => UploadedFile::fake()->createWithContent('baru.png', $png),
        ]);
        $res2->assertOk()->assertJson(['success' => true]);
        $namaBaru = basename(parse_url($res2->json('baris.foto'), PHP_URL_PATH));
        $this->assertFileExists(public_path('foto-jurnal/' . $namaBaru));
        $this->assertFileDoesNotExist(public_path('foto-jurnal/' . $namaFile));

        $this->actingAs($admin)->get('/pembimbing/jurnal?bulan=2026-11')
            ->assertOk()
            ->assertSee($namaBaru);

        $this->actingAs($siswa)->delete('/portal/jurnal/' . $baris['id_jurnal'])
            ->assertOk()
            ->assertJson(['success' => true]);
        $this->assertFileDoesNotExist(public_path('foto-jurnal/' . $namaBaru));
    }
}
