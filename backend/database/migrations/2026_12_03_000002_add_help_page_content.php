<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $definitions = json_decode(file_get_contents(resource_path('content/texts.json')), true, flags: JSON_THROW_ON_ERROR);
        foreach (['HelpPage', 'Footer'] as $section) {
            $record = DB::table('section_contents')->where('section', $section)->first();
            $defaults = array_map(fn ($field) => $field['value'], $definitions[$section]['fields']);
            $texts = $record ? array_replace($defaults, json_decode($record->texts, true, flags: JSON_THROW_ON_ERROR)) : $defaults;
            DB::table('section_contents')->updateOrInsert(['section' => $section], [
                'texts' => json_encode($texts, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'created_at' => $record?->created_at ?? now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Preserve editorial content when rolling back application code.
    }
};
