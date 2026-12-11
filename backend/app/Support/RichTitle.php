<?php

namespace App\Support;

use App\Models\SectionContent;

/** A small, explicit TipTap document format for inline editorial titles. */
class RichTitle
{
    public static function fromPlain(string $text, array $style = []): array
    {
        $marks = [];
        foreach (['weight' => 'bold', 'italic' => 'italic', 'decoration' => 'underline'] as $key => $mark) {
            if (($style[$key] ?? null) === $mark) $marks[] = ['type' => $mark];
        }
        if (preg_match('/^#[a-f0-9]{6}$/i', $style['color'] ?? '')) $marks[] = ['type' => 'textColor', 'attrs' => ['data-color' => $style['color']]];
        $content = [];
        foreach (explode("\n", str_replace("\r\n", "\n", $text)) as $index => $line) {
            if ($index) $content[] = ['type' => 'hardBreak'];
            if ($line !== '') $content[] = ['type' => 'text', 'text' => $line, 'marks' => $marks];
        }
        $level = ['2' => 1, '1.5' => 2, '1.25' => 3, '0.75' => 6][$style['size'] ?? ''] ?? null;
        return ['type' => 'doc', 'content' => [[
            'type' => $level ? 'heading' : 'paragraph',
            ...($level ? ['attrs' => ['level' => $level]] : []),
            'content' => $content,
        ]]];
    }

    public static function clean(array $document): array
    {
        $budget = 2000;
        $walk = function (array $node, int $depth = 0) use (&$walk, &$budget): ?array {
            if ($depth > 8 || --$budget < 0) return null;
            $type = $node['type'] ?? '';
            if (! in_array($type, ['doc', 'paragraph', 'heading', 'lead', 'text', 'hardBreak'], true)) return null;
            if ($type === 'hardBreak') return ['type' => $type];
            if ($type === 'text') {
                $result = ['type' => 'text', 'text' => is_string($node['text'] ?? null) ? $node['text'] : ''];
                foreach ($node['marks'] ?? [] as $mark) {
                    if (in_array($mark['type'] ?? '', ['bold', 'italic', 'underline', 'strike', 'small'], true)) {
                        $result['marks'][] = ['type' => $mark['type']];
                    } elseif (($mark['type'] ?? '') === 'textColor' && preg_match('/^#[a-f0-9]{6}$/i', $mark['attrs']['data-color'] ?? '')) {
                        $result['marks'][] = ['type' => 'textColor', 'attrs' => ['data-color' => $mark['attrs']['data-color']]];
                    }
                }
                return $result;
            }
            $result = ['type' => $type];
            if ($type === 'heading') $result['attrs'] = ['level' => max(1, min(6, (int) ($node['attrs']['level'] ?? 3)))];
            $result['content'] = [];
            foreach ($node['content'] ?? [] as $child) {
                if (is_array($child) && ($safe = $walk($child, $depth + 1))) $result['content'][] = $safe;
            }
            return $result;
        };
        return ($document['type'] ?? '') === 'doc' ? $walk($document) : self::fromPlain('');
    }

    public static function plain(array $node): string
    {
        if (($node['type'] ?? '') === 'text') return $node['text'] ?? '';
        if (($node['type'] ?? '') === 'hardBreak') return "\n";
        return implode(in_array($node['type'] ?? '', ['doc', 'lead'], true) ? "\n" : '', array_map(self::plain(...), $node['content'] ?? []));
    }

    public static function fill(array $data): array
    {
        foreach (SectionContent::definitions()[$data['section']]['fields'] as $key => $field) {
            if (! ($field['formattable'] ?? false)) continue;
            $style = $data['styles'][$key] ?? [];
            $id = $data['section'].'.'.$key;
            // Preserve typography inherited from the original component on first edit.
            $default = [];
            if (in_array($id, ['Hero.text_3', 'Philosophy.text_5', 'QualityPillars.text_2', 'QualityPillars.text_3', 'FeaturedProducts.text_2', 'Gallery.text_2', 'Testimonials.text_1', 'Testimonials.text_2', 'InstagramFeed.text_3', 'Contact.text_8'], true)) $default['italic'] = 'italic';
            if (in_array($id, ['Hero.text_1', 'Philosophy.text_3', 'QualityPillars.text_1', 'InstagramFeed.text_1', 'Locations.text_1', 'Locations.text_5', 'Testimonials.text_3', 'Footer.text_3', 'Footer.text_8', 'Gallery.text_3'], true)) $default['weight'] = 'bold';
            $explicit = array_filter($style, fn ($value) => $value !== null && $value !== 'inherit');
            $data['texts'][$key] = isset($style['document']) ? self::clean($style['document']) : self::fromPlain($data['texts'][$key] ?? '', array_replace($default, $explicit));
        }
        return $data;
    }

    public static function save(array $data, SectionContent $record): array
    {
        $data['texts'] = array_replace($record->texts ?? [], $data['texts'] ?? []);
        $styles = $record->styles ?? [];
        foreach (SectionContent::definitions()[$record->section]['fields'] as $key => $field) {
            if (! ($field['formattable'] ?? false)) continue;
            $value = $data['texts'][$key] ?? [];
            $doc = self::clean(is_array($value) ? $value : self::fromPlain((string) $value));
            $data['texts'][$key] = self::plain($doc);
            $styles[$key] = ['document' => $doc];
        }
        $data['styles'] = $styles;
        return $data;
    }
}
