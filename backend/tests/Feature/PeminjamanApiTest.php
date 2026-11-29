<?php

namespace Tests\Feature;

use App\Models\Buku;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PeminjamanApiTest extends TestCase
{
    use RefreshDatabase;

    private function masuk(?User $user = null): User
    {
        $user ??= User::factory()->create();
        Sanctum::actingAs($user);

        return $user;
    }

    private function pinjam(Buku $buku)
    {
        return $this->postJson('/api/peminjaman', ['buku_id' => $buku->id]);
    }

    public function test_ac1_meminjam_mengurangi_stok_dan_jatuh_tempo_7_hari(): void
    {
        $user = $this->masuk();
        $buku = Buku::factory()->create(['stok' => 5]);

        $this->pinjam($buku)
            ->assertStatus(201)
            ->assertJsonPath('data.buku_id', $buku->id)
            ->assertJsonPath('data.jatuh_tempo', today()->addDays(7)->toDateString());

        $this->assertSame(4, $buku->fresh()->stok);
        $this->assertDatabaseHas('peminjaman', [
            'user_id' => $user->id,
            'buku_id' => $buku->id,
            'aktif' => 1,
        ]);
    }

    public function test_ac2_permintaan_ke_4_ditolak_422_dan_stok_tidak_berubah(): void
    {
        $this->masuk();
        $buku = Buku::factory()->count(4)->create(['stok' => 5]);

        foreach ($buku->take(3) as $b) {
            $this->pinjam($b)->assertStatus(201);
        }

        $this->pinjam($buku[3])
            ->assertStatus(422)
            ->assertJsonPath('kode', 'batas_pinjaman');

        $this->assertSame(5, $buku[3]->fresh()->stok);
        $this->assertDatabaseCount('peminjaman', 3);
    }

    public function test_ac3_buku_dengan_stok_habis_ditolak_422(): void
    {
        $this->masuk();
        $buku = Buku::factory()->create(['stok' => 0]);

        $this->pinjam($buku)
            ->assertStatus(422)
            ->assertJsonPath('kode', 'stok_habis');

        $this->assertDatabaseCount('peminjaman', 0);
    }

    public function test_ac4_buku_yang_sama_tidak_bisa_dipinjam_dua_kali_selagi_aktif(): void
    {
        $this->masuk();
        $buku = Buku::factory()->create(['stok' => 5]);

        $this->pinjam($buku)->assertStatus(201);
        $this->pinjam($buku)
            ->assertStatus(422)
            ->assertJsonPath('kode', 'sudah_dipinjam');

        $this->assertSame(4, $buku->fresh()->stok);
        $this->assertDatabaseCount('peminjaman', 1);
    }

    public function test_ac5_pengembalian_menambah_stok_dan_membebaskan_slot_batas(): void
    {
        $this->masuk();
        $buku = Buku::factory()->count(4)->create(['stok' => 5]);

        $ids = [];
        foreach ($buku->take(3) as $b) {
            $ids[] = $this->pinjam($b)->assertStatus(201)->json('data.id');
        }

        $this->postJson("/api/peminjaman/{$ids[0]}/kembali")->assertOk();

        $this->assertSame(5, $buku[0]->fresh()->stok);
        $this->pinjam($buku[3])->assertStatus(201);
    }

    public function test_ac5_pengembalian_kedua_kali_ditolak_409(): void
    {
        $this->masuk();
        $buku = Buku::factory()->create(['stok' => 5]);
        $id = $this->pinjam($buku)->assertStatus(201)->json('data.id');

        $this->postJson("/api/peminjaman/{$id}/kembali")->assertOk();
        $this->postJson("/api/peminjaman/{$id}/kembali")
            ->assertStatus(409)
            ->assertJsonPath('kode', 'sudah_dikembalikan');

        $this->assertSame(5, $buku->fresh()->stok);
    }

    public function test_ac5_tidak_bisa_mengembalikan_pinjaman_akun_lain_404(): void
    {
        $this->masuk();
        $buku = Buku::factory()->create(['stok' => 5]);
        $id = $this->pinjam($buku)->assertStatus(201)->json('data.id');

        $this->masuk(); // akun lain
        $this->postJson("/api/peminjaman/{$id}/kembali")->assertStatus(404);

        $this->assertSame(4, $buku->fresh()->stok);
        $this->assertNotNull(Peminjaman::find($id)->aktif);
    }

    public function test_ac5_setelah_dikembalikan_buku_yang_sama_boleh_dipinjam_lagi(): void
    {
        $this->masuk();
        $buku = Buku::factory()->create(['stok' => 5]);
        $id = $this->pinjam($buku)->assertStatus(201)->json('data.id');

        $this->postJson("/api/peminjaman/{$id}/kembali")->assertOk();
        $this->pinjam($buku)->assertStatus(201);

        $this->assertDatabaseCount('peminjaman', 2);
    }

    public function test_ac6_tanpa_token_ditolak_401(): void
    {
        $this->getJson('/api/peminjaman')->assertStatus(401);
        $this->postJson('/api/peminjaman', ['buku_id' => 1])->assertStatus(401);
    }

    public function test_ac6_daftar_hanya_memuat_pinjaman_milik_sendiri(): void
    {
        $this->masuk();
        $buku = Buku::factory()->create(['stok' => 5]);
        $this->pinjam($buku)->assertStatus(201);

        $this->getJson('/api/peminjaman')->assertOk()->assertJsonCount(1, 'data');

        $this->masuk(); // akun lain
        $this->getJson('/api/peminjaman')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_ac7_buku_yang_punya_riwayat_peminjaman_tidak_bisa_dihapus(): void
    {
        $this->masuk();
        $buku = Buku::factory()->create(['stok' => 5]);
        $this->pinjam($buku)->assertStatus(201);

        $this->deleteJson("/api/buku/{$buku->id}")
            ->assertStatus(409)
            ->assertJsonPath('kode', 'buku_dipakai');

        $this->assertDatabaseHas('bukus', ['id' => $buku->id]);
    }
}
