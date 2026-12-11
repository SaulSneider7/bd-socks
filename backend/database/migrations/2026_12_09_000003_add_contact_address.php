<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $record = DB::table('section_contents')->where('section', 'Contact')->first();
        if (! $record) return;
        $footer = DB::table('section_contents')->where('section', 'Footer')->first();
        $footerTexts = $footer ? json_decode($footer->texts, true, flags: JSON_THROW_ON_ERROR) : [];
        $texts = json_decode($record->texts, true, flags: JSON_THROW_ON_ERROR);
        // Preserve the existing footer address and any already configured contact fields.
        $texts += ['address' => $footerTexts['text_9'] ?? 'Lima, Perú', 'address_url' => ''];
        DB::table('section_contents')->where('id', $record->id)->update([
            'texts' => json_encode($texts, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]);
    }

    public function down(): void
    {
        // Keep editorial data if application code is rolled back.
    }
};
