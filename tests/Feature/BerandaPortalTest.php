<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Enums\Sifat;
use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BerandaPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_dokumen_disembunyikan_dari_beranda_tetapi_tetap_ada_di_portal(): void
    {
        $dok = Document::factory()->selesai()->create();
        $this->get('/')->assertInertia(fn ($p) => $p->has('terbaru', 1)->has('terpopuler', 1));

        $this->actingAs($dok->pengaju)->put("/arsip/{$dok->id}/beranda", ['tampil' => false])->assertSessionHas('sukses');

        $this->get('/')->assertInertia(fn ($p) => $p->has('terbaru', 0)->has('terpopuler', 0)->where('statistik.dokumen', 1));
        $this->get('/dokumen')->assertInertia(fn ($p) => $p->has('dokumen.data', 1));
        $this->get("/dokumen/{$dok->id}")->assertOk();
        $this->get("/arsip/{$dok->id}")->assertInertia(fn ($p) => $p->where('dokumen.tampil_beranda', false)->where('boleh.beranda', true));
    }

    public function test_hanya_pengaju_gm_dan_admin_yang_mengatur_beranda(): void
    {
        $dok = Document::factory()->selesai()->create();
        $atur = fn (User $u, Document $d) => $this->actingAs($u)->put("/arsip/{$d->id}/beranda", ['tampil' => false]);

        $atur(User::factory()->peran(Peran::Manajer, $dok->division)->create(), $dok)->assertForbidden();
        $atur(User::factory()->peran(Peran::Gm)->create(), $dok)->assertSessionHas('sukses');
        $atur(User::factory()->peran(Peran::Admin)->create(), $dok)->assertSessionHas('sukses');

        $internal = Document::factory()->selesai(Sifat::Internal)->create();
        $atur($internal->pengaju, $internal)->assertForbidden();
    }

    public function test_departemen_dan_pengaju_tidak_dikirim_ke_portal(): void
    {
        $dok = Document::factory()->selesai()->create();

        $this->get("/dokumen/{$dok->id}")->assertInertia(fn ($p) => $p->missing('dokumen.divisi')->missing('dokumen.pengaju')->has('dokumen.judul'));
        $this->get('/')->assertInertia(fn ($p) => $p->missing('terbaru.0.divisi')->missing('terbaru.0.pengaju'));
        $this->get('/dokumen')->assertInertia(fn ($p) => $p->missing('dokumen.data.0.divisi')->missing('dokumen.data.0.pengaju'));
    }
}
