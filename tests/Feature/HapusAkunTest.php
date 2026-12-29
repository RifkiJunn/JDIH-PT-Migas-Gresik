<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\ActivityLog;
use App\Models\Division;
use App\Models\Document;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HapusAkunTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->withoutVite();
        $this->seed();
        $this->admin = User::where('email', 'admin@ptgm.test')->firstOrFail();
    }

    private function baru(): User
    {
        return User::factory()->peran(Peran::Karyawan, Division::firstOrFail())->create();
    }

    public function test_admin_menghapus_akun_tanpa_riwayat(): void
    {
        $user = $this->baru();
        ActivityLog::catat('login', 'Masuk ke sistem', $user);
        $user->notifyNow(new Pemberitahuan('Halo', '/dashboard'), ['database']);

        $this->actingAs($this->admin)->delete("/admin/akun/{$user->id}")->assertSessionHas('sukses');

        $this->assertModelMissing($user);
        $this->assertDatabaseMissing('notifications', ['notifiable_id' => $user->id]);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $this->admin->id, 'aksi' => 'hapus_akun']);
        $this->get('/admin/log?aksi=login')->assertInertia(fn ($p) => $p->where('log.data.0.oleh', 'Akun dihapus'));
    }

    public function test_akun_dengan_riwayat_tidak_bisa_dihapus(): void
    {
        $pengaju = Document::firstOrFail()->pengaju;
        $pengunduh = $this->baru();
        ActivityLog::catat('unduh', 'Unduh dokumen', $pengunduh);

        foreach ([$pengaju, $pengunduh] as $user) {
            $this->actingAs($this->admin)->delete("/admin/akun/{$user->id}")->assertSessionHas('error');
            $this->assertModelExists($user);
        }
    }

    public function test_tidak_bisa_menghapus_akun_sendiri_dan_selain_admin_ditolak(): void
    {
        $this->actingAs($this->admin)->delete("/admin/akun/{$this->admin->id}")->assertSessionHas('error');
        $this->assertModelExists($this->admin);

        $user = $this->baru();
        $this->actingAs(User::where('email', 'gm@ptgm.test')->firstOrFail())->delete("/admin/akun/{$user->id}")->assertForbidden();
        $this->assertModelExists($user);
    }
}
