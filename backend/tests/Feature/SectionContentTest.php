<?php

namespace Tests\Feature;

use App\Filament\Resources\SectionContentResource\Pages\ManageSectionContents;
use App\Models\SectionContent;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class SectionContentTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['is_admin' => true])->save();
        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_text_editor_requires_an_administrator(): void
    {
        $this->get('/admin/textos')->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create());
        $this->get('/admin/textos')->assertForbidden();
        $this->assertFalse(Gate::allows('update', SectionContent::first()));
        $this->admin();
        $this->get('/admin/textos')->assertOk();
        $this->assertFalse(Gate::allows('delete', SectionContent::first()));
    }

    public function test_initial_texts_are_available_for_every_section(): void
    {
        $response = $this->getJson('/api/content')->assertOk();
        foreach (SectionContent::definitions() as $section => $definition) {
            foreach ($definition['fields'] as $key => $field) {
                $this->assertSame($field['value'], $response->json('texts')[$section.'.'.$key]);
            }
        }
        $this->postJson('/api/content', ['texts' => []])->assertMethodNotAllowed();
    }

    public function test_each_component_can_be_edited_and_published_without_changing_other_sections(): void
    {
        $this->admin();
        foreach (SectionContent::all() as $record) {
            $key = array_key_first($record->texts);
            $value = "Título actualizado de {$record->section}\nCon acentos: Perú & algodón";
            $expected = array_replace($record->texts, [$key => $value]);
            Livewire::test(ManageSectionContents::class)
                ->callAction(TestAction::make('edit')->table($record), data: ['texts' => $expected])
                ->assertHasNoActionErrors();
            $this->assertSame($expected, $record->fresh()->texts);
            $this->assertSame($value, $this->getJson('/api/content')->json('texts')[$record->section.'.'.$key]);
        }
    }

    public function test_invalid_text_does_not_overwrite_saved_content(): void
    {
        $this->admin();
        $record = SectionContent::where('section', 'Hero')->firstOrFail();
        $original = $record->texts;
        foreach (['', str_repeat('x', 5001)] as $invalid) {
            Livewire::test(ManageSectionContents::class)
                ->callAction(TestAction::make('edit')->table($record), data: ['texts' => array_replace($original, ['text_1' => $invalid])])
                ->assertHasActionErrors(['texts.text_1']);
            $this->assertSame($original, $record->fresh()->texts);
        }
    }

    public function test_help_answers_can_be_edited_and_migration_preserves_editorial_changes(): void
    {
        $this->admin();
        $record = SectionContent::where('section', 'HelpPage')->firstOrFail();
        $texts = array_replace($record->texts, ['shipping_answer' => 'Consulta nuestros envíos disponibles.']);
        Livewire::test(ManageSectionContents::class)
            ->callAction(TestAction::make('edit')->table($record), data: ['texts' => $texts])
            ->assertHasNoActionErrors();
        $footer = SectionContent::where('section', 'Footer')->firstOrFail();
        $footer->update(['texts' => array_replace($footer->texts, ['text_1' => 'Mi marca'])]);
        $migration = require database_path('migrations/2026_12_03_000002_add_help_page_content.php');
        $migration->up();
        $this->assertSame('Mi marca', $footer->fresh()->texts['text_1']);
        $this->assertSame($texts, $record->fresh()->texts);
        $this->assertSame('Consulta nuestros envíos disponibles.', $this->getJson('/api/content')->json('texts')['HelpPage.shipping_answer']);
        $this->assertSame(1, SectionContent::where('section', 'HelpPage')->count());
    }
}
