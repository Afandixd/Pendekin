<?php

namespace Tests\Feature;

use App\Models\Click;
use App\Models\Link;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerLinkTest extends TestCase
{
    use RefreshDatabase;

    private const SAYA = 'token-saya-1234567890';
    private const ORANG_LAIN = 'token-orang-lain-12345';

    private function buatLink(string $alias, string $token): void
    {
        $this->postJson('/api/links', ['url' => 'https://tokoku.com/'.$alias, 'alias' => $alias], ['X-Owner-Token' => $token])
            ->assertStatus(201);
    }

    public function test_daftar_hanya_berisi_link_milik_token(): void
    {
        $this->buatLink('punyaku', self::SAYA);
        $this->buatLink('punyanya', self::ORANG_LAIN);

        $this->getJson('/api/links', ['X-Owner-Token' => self::SAYA])
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', 'punyaku')
            ->assertJsonPath('data.0.clicks', 0);
    }

    public function test_daftar_tanpa_token_ditolak_401(): void
    {
        $this->getJson('/api/links')->assertStatus(401);
    }

    public function test_token_format_salah_ditolak_422(): void
    {
        $this->getJson('/api/links', ['X-Owner-Token' => 'pendek'])->assertStatus(422);
    }

    public function test_redirect_berhasil_mencatat_klik(): void
    {
        $this->buatLink('promo', self::SAYA);

        $this->get('/promo')->assertStatus(302);
        $this->get('/promo')->assertStatus(302);

        $this->assertSame(2, Click::count());
    }

    public function test_redirect_410_tidak_mencatat_klik(): void
    {
        $this->postJson('/api/links', ['url' => 'https://a.com', 'alias' => 'mati', 'is_active' => false]);

        $this->get('/mati')->assertStatus(410);

        $this->assertSame(0, Click::count());
    }

    public function test_statistik_klik_dikelompokkan_per_hari(): void
    {
        $this->buatLink('promo', self::SAYA);
        $id = Link::where('code', 'promo')->value('id');
        foreach (['2026-11-28 08:00:00', '2026-11-28 20:00:00', '2026-11-29 09:00:00'] as $waktu) {
            Click::create(['link_id' => $id, 'clicked_at' => $waktu]);
        }

        $this->getJson('/api/links/promo/stats', ['X-Owner-Token' => self::SAYA])
            ->assertOk()
            ->assertJson([
                'code' => 'promo',
                'total_clicks' => 3,
                'per_day' => [
                    ['date' => '2026-11-28', 'clicks' => 2],
                    ['date' => '2026-11-29', 'clicks' => 1],
                ],
            ]);
    }

    public function test_statistik_link_orang_lain_404(): void
    {
        $this->buatLink('punyanya', self::ORANG_LAIN);

        $this->getJson('/api/links/punyanya/stats', ['X-Owner-Token' => self::SAYA])->assertStatus(404);
    }

    public function test_nonaktifkan_link_membuat_redirect_410_meski_sudah_tercache(): void
    {
        $this->buatLink('promo', self::SAYA);
        $this->get('/promo')->assertStatus(302); // data aktif masuk cache

        $this->patchJson('/api/links/promo/deactivate', [], ['X-Owner-Token' => self::SAYA])
            ->assertOk()
            ->assertJson(['is_active' => false]);

        $this->get('/promo')->assertStatus(410);
    }

    public function test_alias_milik_sendiri_dikirim_ulang_memperbarui_link(): void
    {
        $this->buatLink('promo', self::SAYA);
        $this->get('/promo')->assertStatus(302); // data aktif masuk cache

        $this->postJson('/api/links', ['url' => 'https://tokoku.com/promo', 'alias' => 'promo', 'is_active' => false], ['X-Owner-Token' => self::SAYA])
            ->assertStatus(200)
            ->assertJson(['code' => 'promo', 'is_active' => false]);
        $this->get('/promo')->assertStatus(410);

        $this->postJson('/api/links', ['url' => 'https://tokoku.com/baru', 'alias' => 'promo'], ['X-Owner-Token' => self::SAYA])
            ->assertStatus(200)
            ->assertJson(['is_active' => true]);
        $this->get('/promo')->assertRedirect('https://tokoku.com/baru');

        $this->assertSame(1, Link::where('code', 'promo')->count());
    }

    public function test_alias_milik_orang_lain_tetap_ditolak_422(): void
    {
        $this->buatLink('punyanya', self::ORANG_LAIN);

        $this->postJson('/api/links', ['url' => 'https://a.com', 'alias' => 'punyanya', 'is_active' => false], ['X-Owner-Token' => self::SAYA])
            ->assertStatus(422);
        $this->get('/punyanya')->assertStatus(302);
    }

    public function test_link_nonaktif_bisa_diaktifkan_lagi(): void
    {
        $this->buatLink('promo', self::SAYA);
        $this->patchJson('/api/links/promo/deactivate', [], ['X-Owner-Token' => self::SAYA]);
        $this->get('/promo')->assertStatus(410);

        $this->patchJson('/api/links/promo/activate', [], ['X-Owner-Token' => self::SAYA])
            ->assertOk()
            ->assertJson(['is_active' => true]);
        $this->get('/promo')->assertStatus(302);
    }

    public function test_hapus_link_beserta_kliknya_lalu_redirect_404(): void
    {
        $this->buatLink('promo', self::SAYA);
        $this->get('/promo')->assertStatus(302); // 1 klik + masuk cache

        $this->deleteJson('/api/links/promo', [], ['X-Owner-Token' => self::SAYA])
            ->assertOk()
            ->assertJson(['deleted' => true]);

        $this->get('/promo')->assertStatus(404);
        $this->assertSame(0, Click::count());
    }

    public function test_tidak_bisa_menghapus_link_orang_lain(): void
    {
        $this->buatLink('punyanya', self::ORANG_LAIN);

        $this->deleteJson('/api/links/punyanya', [], ['X-Owner-Token' => self::SAYA])->assertStatus(404);
        $this->assertSame(1, Link::where('code', 'punyanya')->count());
    }

    public function test_tidak_bisa_menonaktifkan_link_orang_lain(): void
    {
        $this->buatLink('punyanya', self::ORANG_LAIN);

        $this->patchJson('/api/links/punyanya/deactivate', [], ['X-Owner-Token' => self::SAYA])->assertStatus(404);
        $this->assertTrue(Link::where('code', 'punyanya')->value('is_active'));
    }
}
