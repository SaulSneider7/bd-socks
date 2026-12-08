<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SectionContent extends Model
{
    protected $fillable = ['section', 'texts'];

    protected function casts(): array
    {
        return ['texts' => 'array'];
    }

    public static function definitions(): array
    {
        return json_decode(file_get_contents(resource_path('content/texts.json')), true, flags: JSON_THROW_ON_ERROR);
    }
}
