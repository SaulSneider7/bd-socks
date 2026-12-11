<?php

namespace Tests\Feature;

use App\Filament\Resources\SectionContentResource\Pages\ManageSectionContents;
use App\Models\SectionContent;
use App\Models\User;
use App\Support\RichTitle;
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

    public function test_contact_address_and_link_can_be_saved_or_hidden(): void
    {
        $this->admin();
        $record = SectionContent::where('section', 'Contact')->firstOrFail();
        $texts = array_replace($record->texts, ['address' => 'Av. de prueba 123, Lima', 'address_url' => 'https://maps.google.com/?q=Lima']);
        Livewire::test(ManageSectionContents::class)
            ->callAction(TestAction::make('edit')->table($record), data: ['texts' => $texts])->assertHasNoActionErrors();
        $response = $this->getJson('/api/content')->assertOk();
        $this->assertSame($texts['address'], $response->json('texts')['Contact.address']);
        $this->assertSame($texts['address_url'], $response->json('texts')['Contact.address_url']);
        foreach (['javascript:alert(1)', 'ftp://example.com', '/relative-map'] as $invalid) {
            Livewire::test(ManageSectionContents::class)
                ->callAction(TestAction::make('edit')->table($record), data: ['texts' => array_replace($texts, ['address_url' => $invalid])])
                ->assertHasActionErrors(['texts.address_url']);
        }
        Livewire::test(ManageSectionContents::class)
            ->callAction(TestAction::make('edit')->table($record), data: ['texts' => array_replace($texts, ['address' => '', 'address_url' => ''])])
            ->assertHasNoActionErrors();
        $this->assertSame('', $record->fresh()->texts['address']);
        $this->assertSame('', $record->fresh()->texts['address_url']);
    }

    public function test_address_migration_preserves_the_existing_footer_and_contact_edits(): void
    {
        $contact = SectionContent::where('section', 'Contact')->firstOrFail();
        $footer = SectionContent::where('section', 'Footer')->firstOrFail();
        $footer->update(['texts' => array_replace($footer->texts, ['text_9' => 'Mi dirección existente'])]);
        $texts = $contact->texts;
        unset($texts['address'], $texts['address_url']);
        $contact->update(['texts' => $texts]);
        $migration = require database_path('migrations/2026_12_09_000003_add_contact_address.php');
        $migration->up();
        $this->assertSame('Mi dirección existente', $contact->fresh()->texts['address']);
        $contact->update(['texts' => array_replace($contact->fresh()->texts, ['address' => '', 'address_url' => 'https://example.com/map'])]);
        $migration->up();
        $this->assertSame('', $contact->fresh()->texts['address']);
        $this->assertSame('https://example.com/map', $contact->fresh()->texts['address_url']);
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
        foreach ([str_repeat('x', 5001)] as $invalid) {
            Livewire::test(ManageSectionContents::class)
                ->callAction(TestAction::make('edit')->table($record), data: ['texts' => array_replace($original, ['text_1' => $invalid])])
                ->assertHasActionErrors(['texts.text_1']);
            $this->assertSame($original, $record->fresh()->texts);
        }
    }

    public function test_optional_headings_and_overlines_stay_empty_and_publish_formatting(): void
    {
        $this->admin();
        $record = SectionContent::where('section', 'Hero')->firstOrFail();
        $styles = ['text_3' => ['size' => '1.5', 'weight' => 'bold', 'italic' => 'normal', 'decoration' => 'underline', 'color' => '#123456']];
        $document = RichTitle::fromPlain('Mi título', $styles['text_3']);
        $texts = array_replace($record->texts, ['text_1' => RichTitle::fromPlain(''), 'text_2' => RichTitle::fromPlain(''), 'text_3' => $document]);
        Livewire::test(ManageSectionContents::class)
            ->callAction(TestAction::make('edit')->table($record), data: ['texts' => $texts, 'styles' => $styles])
            ->assertHasNoActionErrors();
        $this->assertSame('', $record->fresh()->texts['text_1']);
        $this->assertSame('', $record->fresh()->texts['text_2']);
        $response = $this->getJson('/api/content')->assertOk();
        $this->assertSame('', $response->json('texts')['Hero.text_2']);
        $this->assertSame(RichTitle::clean($document), $response->json('styles')['Hero.text_3']['document']);
        $this->assertSame('Mi título', $response->json('texts')['Hero.text_3']);
        $filled = RichTitle::fill($record->fresh()->toArray());
        $this->assertSame(RichTitle::clean($document), $filled['texts']['text_3']);
    }

    public function test_editor_rejects_invalid_styles_and_keeps_action_labels_required(): void
    {
        $this->admin();
        $record = SectionContent::where('section', 'Hero')->firstOrFail();
        Livewire::test(ManageSectionContents::class)
            ->callAction(TestAction::make('edit')->table($record), data: [
                'texts' => array_replace($record->texts, ['text_5' => '']),
                'styles' => ['text_2' => ['size' => '900', 'weight' => 'invalid', 'color' => 'url(https://example.com)']],
            ])->assertHasActionErrors(['texts.text_5']);
        $this->assertNull($record->fresh()->styles);
    }

    public function test_rich_title_keeps_partial_marks_and_removes_unsupported_content(): void
    {
        $this->admin();
        $record = SectionContent::where('section', 'Hero')->firstOrFail();
        $doc = ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [
            ['type' => 'text', 'text' => 'Una '],
            ['type' => 'text', 'text' => 'palabra', 'marks' => [['type' => 'bold'], ['type' => 'textColor', 'attrs' => ['data-color' => '#C5A059']]]],
            ['type' => 'hardBreak'],
            ['type' => 'text', 'text' => '<script>alert(1)</script>'],
        ]]]];
        Livewire::test(ManageSectionContents::class)
            ->callAction(TestAction::make('edit')->table($record), data: ['texts' => array_replace($record->texts, ['text_2' => $doc])])
            ->assertHasNoActionErrors();
        $this->assertSame("Una palabra\n<script>alert(1)</script>", $record->fresh()->texts['text_2']);
        $this->assertSame($doc, $record->fresh()->styles['text_2']['document']);
        $unsafe = ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [
            ['type' => 'image', 'attrs' => ['src' => 'https://example.com/tracker']],
            ['type' => 'text', 'text' => 'Visible', 'marks' => [['type' => 'link', 'attrs' => ['href' => 'javascript:alert(1)']], ['type' => 'textColor', 'attrs' => ['data-color' => 'url(evil)']]]],
        ]]]];
        $safe = RichTitle::clean($unsafe);
        $this->assertSame('Visible', RichTitle::plain($safe));
        $this->assertStringNotContainsString('evil', json_encode($safe));
        $this->assertStringNotContainsString('javascript', json_encode($safe));
        $this->assertStringNotContainsString('image', json_encode($safe));
        $lead = ['type' => 'doc', 'content' => [['type' => 'lead', 'content' => $doc['content']]]];
        $this->assertSame($lead, RichTitle::clean($lead));
        $this->assertSame(RichTitle::plain($doc), RichTitle::plain($lead));
    }

    public function test_existing_plain_text_and_styles_are_loaded_without_interpreting_html(): void
    {
        $data = ['section' => 'Hero', 'texts' => ['text_1' => '', 'text_2' => '<b>Literal</b>', 'text_3' => 'Anterior'],
            'styles' => ['text_2' => ['size' => '1.5', 'weight' => 'bold', 'color' => '#123456']]];
        $filled = RichTitle::fill($data);
        $this->assertSame('<b>Literal</b>', RichTitle::plain($filled['texts']['text_2']));
        $this->assertSame(2, $filled['texts']['text_2']['content'][0]['attrs']['level']);
        $this->assertSame('bold', $filled['texts']['text_2']['content'][0]['content'][0]['marks'][0]['type']);
    }

    public function test_brand_migration_preserves_edits_blanks_and_styles(): void
    {
        $record = SectionContent::where('section', 'Hero')->firstOrFail();
        $record->update(['texts' => ['text_1' => '', 'text_2' => 'Mi colección BD Socks favorita', 'text_3' => 'Texto propio'], 'styles' => ['text_2' => ['weight' => 'bold']]]);
        $migration = require database_path('migrations/2026_12_09_000002_rename_brand_to_bd.php');
        $migration->up();
        $migration->up();
        $this->assertSame(['text_1' => '', 'text_2' => 'Mi colección BD favorita', 'text_3' => 'Texto propio'], $record->fresh()->texts);
        $this->assertSame(['text_2' => ['weight' => 'bold']], $record->fresh()->styles);
    }

    public function test_shipping_policy_can_be_edited_and_migration_preserves_editorial_changes(): void
    {
        $this->admin();
        $record = SectionContent::where('section', 'HelpPage')->firstOrFail();
        $texts = array_replace($record->texts, ['paid_shipping' => 'Envío editado desde administración.', 'admin_email' => 'consultas@example.com', 'return_period' => 'Plazo editado de devolución.']);
        Livewire::test(ManageSectionContents::class)
            ->callAction(TestAction::make('edit')->table($record), data: ['texts' => $texts])
            ->assertHasNoActionErrors();
        $footer = SectionContent::where('section', 'Footer')->firstOrFail();
        $footer->update(['texts' => array_replace($footer->texts, ['text_1' => 'Mi marca'])]);
        $migration = require database_path('migrations/2026_12_09_000004_add_shipping_returns_page.php');
        $migration->up();
        $this->assertSame('Mi marca', $footer->fresh()->texts['text_1']);
        $this->assertSame($texts, $record->fresh()->texts);
        $response = $this->getJson('/api/content')->assertOk();
        $this->assertSame('Envío editado desde administración.', $response->json('texts')['HelpPage.paid_shipping']);
        $this->assertSame('consultas@example.com', $response->json('texts')['HelpPage.admin_email']);
        Livewire::test(ManageSectionContents::class)
            ->callAction(TestAction::make('edit')->table($record), data: ['texts' => array_replace($texts, ['admin_email' => 'javascript:alert(1)'])])
            ->assertHasActionErrors(['texts.admin_email']);
        $this->assertSame(1, SectionContent::where('section', 'HelpPage')->count());
    }

    public function test_shipping_migration_adds_the_confirmed_policy_without_deleting_old_faq(): void
    {
        $record = SectionContent::where('section', 'HelpPage')->firstOrFail();
        $record->update(['texts' => ['title' => 'Ayuda y consultas', 'shipping_answer' => 'Respuesta anterior personalizada']]);
        $footer = SectionContent::where('section', 'Footer')->firstOrFail();
        $footer->update(['texts' => array_replace($footer->texts, ['help_link' => 'Ayuda y consultas'])]);
        $migration = require database_path('migrations/2026_12_09_000004_add_shipping_returns_page.php');
        $migration->up();
        $texts = $record->fresh()->texts;
        $this->assertSame('Envíos y devoluciones', $texts['page_title']);
        $this->assertSame('S/12 soles para pedidos inferiores a S/59.99', $texts['paid_shipping']);
        $this->assertSame('Gratis para pedidos superiores a S/60.00', $texts['free_shipping']);
        $this->assertSame('Respuesta anterior personalizada', $texts['shipping_answer']);
        $this->assertSame('Envíos y devoluciones', $footer->fresh()->texts['help_link']);
        $migration->up();
        $this->assertSame($texts, $record->fresh()->texts);
    }
}
