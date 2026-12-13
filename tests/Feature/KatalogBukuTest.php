<?php

namespace Tests\Feature;

use App\Models\Buku;
use App\Models\Kategori;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KatalogBukuTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $pembaca;
    private Kategori $pemrograman;
    private Kategori $basisData;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->pembaca = User::factory()->create(['role' => 'pembaca']);

        $this->pemrograman = Kategori::create(['nama' => 'Pemrograman']);
        $this->basisData = Kategori::create(['nama' => 'Basis Data']);

        Buku::create([
            'kode' => 'BK001',
            'judul' => 'Dasar PHP',
            'kategori_id' => $this->pemrograman->id,
        ]);

        Buku::create([
            'kode' => 'BK002',
            'judul' => 'Belajar Laravel',
            'kategori_id' => $this->pemrograman->id,
        ]);
    }

    public function test_admin_filter_judul_laravel_melihat_bk002_dan_kolom_aksi(): void
    {
        $response = $this->actingAs($this->admin)->get('/buku?cari=Laravel');

        $response->assertOk()
            ->assertSee('BK002')
            ->assertSee('Belajar Laravel')
            ->assertDontSee('BK001')
            ->assertSee('Tambah Buku')
            ->assertSee('Ubah')
            ->assertSee('Hapus');
    }

    public function test_pembaca_filter_judul_laravel_tanpa_kolom_aksi(): void
    {
        $response = $this->actingAs($this->pembaca)->get('/buku?cari=Laravel');

        $response->assertOk()
            ->assertSee('BK002')
            ->assertDontSee('BK001')
            ->assertDontSee('Tambah Buku')
            ->assertDontSee('Hapus');
    }

    public function test_filter_kategori_pemrograman_menampilkan_bk001_dan_bk002(): void
    {
        Buku::create([
            'kode' => 'BK009',
            'judul' => 'Desain SQL',
            'kategori_id' => $this->basisData->id,
        ]);

        $response = $this->actingAs($this->pembaca)
            ->get('/buku?kategori_id=' . $this->pemrograman->id);

        $response->assertOk()
            ->assertSee('BK001')
            ->assertSee('BK002')
            ->assertDontSee('BK009');
    }

    public function test_pencarian_tidak_ditemukan_menampilkan_pesan_kosong(): void
    {
        $response = $this->actingAs($this->pembaca)->get('/buku?cari=TidakAda');

        $response->assertOk()
            ->assertSee('Buku tidak ditemukan.');
    }

    public function test_filter_kategori_tidak_valid_ditolak_dan_menampilkan_pesan_error(): void
    {
        $response = $this->actingAs($this->admin)
            ->from('/buku')
            ->followingRedirects()
            ->get('/buku?kategori_id=999');

        $response->assertOk()
            ->assertSee('The selected kategori id is invalid.');
    }

    public function test_filter_tidak_valid_tanpa_referer_tetap_redirect_ke_buku_dengan_error(): void
    {
        $this->actingAs($this->admin)
            ->get('/buku?kategori_id=999')
            ->assertRedirect(route('buku.index'));

        $this->actingAs($this->admin)
            ->followingRedirects()
            ->get('/buku?kategori_id=999')
            ->assertOk()
            ->assertSee('The selected kategori id is invalid.');
    }

    public function test_pembaca_ditolak_403_saat_akses_create_dan_post_buku(): void
    {
        $this->actingAs($this->pembaca)
            ->get('/buku/create')
            ->assertForbidden();

        $this->actingAs($this->pembaca)
            ->post('/buku', [
                'kode' => 'BK099',
                'judul' => 'Buku Ilegal',
                'kategori_id' => $this->pemrograman->id,
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('bukus', ['kode' => 'BK099']);
    }

    public function test_admin_dapat_menambah_mengubah_dan_menghapus_buku(): void
    {
        $this->actingAs($this->admin)
            ->post('/buku', [
                'kode' => 'BK004',
                'judul' => 'Basis Data Lanjut',
                'kategori_id' => $this->basisData->id,
            ])
            ->assertRedirect(route('buku.index'));

        $buku = Buku::where('kode', 'BK004')->firstOrFail();

        $this->actingAs($this->admin)
            ->put(route('buku.update', $buku), [
                'kode' => 'BK004',
                'judul' => 'Basis Data Relasional',
                'kategori_id' => $this->basisData->id,
            ])
            ->assertRedirect(route('buku.index'));

        $this->assertDatabaseHas('bukus', [
            'kode' => 'BK004',
            'judul' => 'Basis Data Relasional',
        ]);

        $this->actingAs($this->admin)
            ->delete(route('buku.destroy', $buku))
            ->assertRedirect(route('buku.index'));

        $this->assertDatabaseMissing('bukus', ['kode' => 'BK004']);
    }

    public function test_pengguna_belum_login_diarahkan_ke_halaman_login(): void
    {
        $this->get('/buku')->assertRedirect(route('login'));
    }
}
