<?php

namespace Tests\Feature;

use App\Models\Link;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Test regresi untuk insiden Jenkins Build #10:
 * seeder gagal di Deploy sehingga kode "contoh" tidak pernah dibuat
 * dan Smoke Test mendapat 404 alih-alih 302.
 */
class SeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_seeder_is_idempotent_when_run_twice(): void
    {
        // Jenkins menjalankan db:seed di SETIAP deploy, jadi dua kali jalan harus aman.
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, Link::where('code', 'contoh')->count());
    }

    public function test_seeded_example_code_redirects_with_302(): void
    {
        $this->seed(DatabaseSeeder::class);

        $link = Link::where('code', 'contoh')->firstOrFail();

        $response = $this->get('/contoh');

        $response->assertStatus(302);
        $response->assertRedirect($link->target_url);
    }

    public function test_seeder_does_not_create_users(): void
    {
        // Pendekin tidak memakai login, jadi seeder tidak boleh membuat user.
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(0, User::count());
    }
}
