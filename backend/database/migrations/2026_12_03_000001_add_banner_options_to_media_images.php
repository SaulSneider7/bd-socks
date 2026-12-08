<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media_images', function (Blueprint $table) {
            $table->string('link_url', 2048)->nullable();
            $table->string('mobile_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('media_images', fn (Blueprint $table) => $table->dropColumn(['link_url', 'mobile_path']));
    }
};
