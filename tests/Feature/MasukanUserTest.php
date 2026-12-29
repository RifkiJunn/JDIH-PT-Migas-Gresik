<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

/** Masukan pengguna November 2026: ekspor Excel, filter tanggal approval, halaman Tentang oleh Admin, email notifikasi. */
class MasukanUserTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->withoutVite();
        $this->seed();
    }

    private function akun(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    public function test_ekspor_excel_berisi_dokumen_yang_boleh_dilihat_dan_ikut_filter(): void
    {
        $gm = $this->akun('gm@ptgm.test');
        $dok = Document::arsipUntuk($gm)->firstOrFail();

        $res = $this->actingAs($gm)->get('/arsip/ekspor?q='.urlencode($dok->judul))->assertOk();
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($res->baseResponse->getFile()->getPathname()));
        $lembar = $zip->getFromName('xl/worksheets/sheet1.xml');
        $this->assertStringContainsString('Departemen', $lembar);
        $this->assertStringContainsString(htmlspecialchars($dok->judul, ENT_XML1 | ENT_QUOTES), $lembar);
        $this->assertNotFalse(simplexml_load_string($lembar));

        // Admin juga bisa (semua peran).
        $this->actingAs($this->akun('admin@ptgm.test'))->get('/arsip/ekspor')->assertOk();
    }

    public function test_approval_disaring_rentang_tanggal(): void
    {
        $manajer = $this->akun('manajer.legal@ptgm.test');
        $this->assertNotEmpty(Document::antrean($manajer)->get());

        $this->actingAs($manajer)->get('/approval?dari=2000-01-01&sampai=2000-01-31')
            ->assertInertia(fn ($p) => $p->has('menunggu', 0)->where('tanggal.dari', '2000-01-01'));
        $this->get('/approval?dari=2026-02-01&sampai=2026-01-01')->assertSessionHasErrors('sampai');
    }

    public function test_admin_mengubah_halaman_tentang_dan_tampil_di_portal(): void
    {
        $this->actingAs($this->akun('admin@ptgm.test'))->put('/admin/tentang', [
            'pengantar' => 'Pembuka baru', 'tentang' => "Paragraf satu.\n\nParagraf dua.", 'dasar_hukum' => '',
            'alamat' => 'Jl. Contoh 1, Gresik', 'email' => 'jdih@contoh.id', 'telepon' => '',
            'faq' => [['tanya' => 'Tanya?', 'jawab' => 'Jawab.']], 'privasi' => 'Privasi.',
        ])->assertSessionHasNoErrors();

        $this->get('/profil')->assertInertia(fn ($p) => $p
            ->where('isi.pengantar', 'Pembuka baru')->where('isi.faq.0.tanya', 'Tanya?')->where('alamat', 'Jl. Contoh 1, Gresik'));
        $this->actingAs($this->akun('karyawan.legal@ptgm.test'))->put('/admin/tentang', [])->assertForbidden();
    }

    public function test_notifikasi_dikirim_ke_lonceng_dan_email(): void
    {
        $n = new Pemberitahuan('Halo', '/dashboard');
        $this->assertSame(['database', 'mail'], $n->via(new User));
    }

    public function test_email_memuat_dokumen_catatan_dan_tautan(): void
    {
        $dok = Document::firstOrFail();
        $dok->judul = 'Perjanjian <b>A</b> & B';
        $this->akun('karyawan.legal@ptgm.test')->notifyNow(
            Pemberitahuan::dokumen($dok, 'Pesan', 'Perlu direvisi', 'Perbaiki.', 'Perbaiki pengajuan', "Baris satu\nBaris dua"), ['mail']);

        $email = app('mailer')->getSymfonyTransport()->messages()->last()->getOriginalMessage();
        $this->assertSame('Perlu direvisi: Perjanjian <b>A</b> & B', $email->getSubject());
        $this->assertStringContainsString('Perjanjian &lt;b&gt;A&lt;/b&gt; &amp; B', $email->getHtmlBody());
        $this->assertStringContainsString("Baris satu<br />\nBaris dua", $email->getHtmlBody());
        $this->assertStringContainsString(url("/arsip/{$dok->id}"), $email->getTextBody());
        $this->assertCount(1, $email->getAttachments());
    }

    public function test_pusat_notifikasi_menampilkan_dan_menyaring_milik_sendiri(): void
    {
        $u = $this->akun('karyawan.legal@ptgm.test');
        $u->notifyNow(new Pemberitahuan('Satu', '/dashboard'), ['database']);
        $u->notifyNow(new Pemberitahuan('Dua', '/dashboard'), ['database']);
        $u->notifications()->first()->markAsRead();
        $this->akun('manajer.legal@ptgm.test')->notifyNow(new Pemberitahuan('Orang lain', '/dashboard'), ['database']);

        $this->actingAs($u)->get('/notifikasi')->assertOk()
            ->assertInertia(fn ($p) => $p->component('notifikasi/index')->has('daftar.data', 2)->where('jumlah.belum', 1));
        $this->get('/notifikasi?filter=belum')
            ->assertInertia(fn ($p) => $p->has('daftar.data', 1)->where('filter', 'belum'));
    }
}
