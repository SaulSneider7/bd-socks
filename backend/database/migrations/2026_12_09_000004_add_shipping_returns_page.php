<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $definitions = json_decode(file_get_contents(resource_path('content/texts.json')), true, flags: JSON_THROW_ON_ERROR);
        DB::transaction(function () use ($definitions): void {
            $record = DB::table('section_contents')->where('section', 'HelpPage')->first();
            $saved = $record ? json_decode($record->texts, true, flags: JSON_THROW_ON_ERROR) : [];
            $defaults = array_map(fn ($field) => $field['value'], $definitions['HelpPage']['fields']);
            // New keys preserve the old FAQ as archived editorial data and retain later edits.
            DB::table('section_contents')->updateOrInsert(['section' => 'HelpPage'], [
                'texts' => json_encode(array_replace($defaults, $saved), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'created_at' => $record?->created_at ?? now(), 'updated_at' => now(),
            ]);
            $footer = DB::table('section_contents')->where('section', 'Footer')->first();
            if ($footer) {
                $texts = json_decode($footer->texts, true, flags: JSON_THROW_ON_ERROR);
                // Rename the standard navigation label; preserve a separately customized label.
                if (! isset($texts['help_link']) || $texts['help_link'] === 'Ayuda y consultas') {
                    $texts['help_link'] = $definitions['Footer']['fields']['help_link']['value'];
                    DB::table('section_contents')->where('id', $footer->id)->update([
                        'texts' => json_encode($texts, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        // Preserve editorial content; restoring the old application can still read the FAQ keys.
    }
};
