<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('section_contents', function (Blueprint $table) {
            $table->id();
            $table->string('section')->unique();
            $table->json('texts');
            $table->timestamps();
        });

        $definitions = json_decode(file_get_contents(resource_path('content/texts.json')), true, flags: JSON_THROW_ON_ERROR);
        foreach ($definitions as $section => $definition) {
            DB::table('section_contents')->insert([
                'section' => $section,
                'texts' => json_encode(array_map(fn ($field) => $field['value'], $definition['fields']), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('section_contents');
    }
};
