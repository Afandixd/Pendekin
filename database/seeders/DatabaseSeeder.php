<?php

namespace Database\Seeders;

use App\Models\Link;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * Dijalankan Jenkins di SETIAP deploy, jadi harus idempotent.
     * Kode "contoh" harus sama dengan SMOKE_CODE di Jenkinsfile.
     * Jangan pakai factory: image runtime di-install dengan --no-dev.
     */
    public function run(): void
    {
        Link::updateOrCreate(
            ['code' => 'contoh'],
            [
                'target_url' => 'https://www.google.com',
                'is_active' => true,
                'expires_at' => null,
            ]
        );
    }
}
