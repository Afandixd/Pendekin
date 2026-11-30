<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('links', function (Blueprint $table) {
            $table->string('owner_token', 64)->nullable()->index()->after('code');
        });

        Schema::create('clicks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('link_id')->constrained()->cascadeOnDelete();
            $table->dateTime('clicked_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clicks');

        Schema::table('links', function (Blueprint $table) {
            $table->dropIndex(['owner_token']);
            $table->dropColumn('owner_token');
        });
    }
};
