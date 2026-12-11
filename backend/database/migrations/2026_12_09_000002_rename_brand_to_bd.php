<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $rename = fn (string $value): string => preg_replace('/\bBD SOCKS\b/iu', 'BD', $value);
        DB::transaction(function () use ($rename): void {
            foreach (DB::table('section_contents')->get() as $record) {
                $texts = json_decode($record->texts, true, flags: JSON_THROW_ON_ERROR);
                $updated = array_map(fn ($value) => is_string($value) ? $rename($value) : $value, $texts);
                if ($texts !== $updated) DB::table('section_contents')->where('id', $record->id)->update([
                    'texts' => json_encode($updated, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                ]);
            }
            // Only editorial text: never rename file paths, accounts, URLs or credentials.
            foreach (['products' => ['name', 'description'], 'media_images' => ['alt'], 'locations' => ['title']] as $table => $columns) {
                foreach (DB::table($table)->get() as $record) {
                    $values = [];
                    foreach ($columns as $column) {
                        if (is_string($record->$column) && $record->$column !== $rename($record->$column)) $values[$column] = $rename($record->$column);
                    }
                    if ($values) DB::table($table)->where('id', $record->id)->update($values);
                }
            }
        });
    }

    public function down(): void
    {
        // Editorial changes cannot be reversed without changing legitimate uses of BD.
    }
};
