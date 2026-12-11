<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SectionContentResource\Pages\ManageSectionContents;
use App\Models\SectionContent;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use App\Support\RichTitle;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\RichEditorTool;
use Filament\Forms\Components\RichEditor\ToolbarButtonGroup;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SectionContentResource extends Resource
{
    protected static ?string $model = SectionContent::class;
    protected static ?string $slug = 'textos';
    protected static ?string $modelLabel = 'textos de sección';
    protected static ?string $pluralModelLabel = 'Textos de secciones';
    protected static ?int $navigationSort = 5;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-pencil-square';

    public static function canCreate(): bool { return false; }

    public static function form(Schema $schema): Schema
    {
        return $schema->components(function (?SectionContent $record): array {
            $fields = SectionContent::definitions()[$record?->section]['fields'] ?? [];
            $components = [];
            foreach ($fields as $key => $field) {
                if ($field['hidden'] ?? false) continue;
                if (($field['type'] ?? null) === 'email') {
                    $components[] = TextInput::make('texts.'.$key)->label($field['label'])
                        ->email()->required()->maxLength(254)
                        ->helperText('Correo que recibirá las consultas de envíos, devoluciones y cambios.')
                        ->columnSpanFull();
                    continue;
                }
                if (($field['type'] ?? null) === 'url') {
                    $components[] = TextInput::make('texts.'.$key)->label($field['label'])
                        ->nullable()->maxLength(2048)->rules(['nullable', 'url:http,https'])
                        ->dehydrateStateUsing(fn (?string $state): string => trim($state ?? ''))
                        ->helperText($field['help'] ?? 'URL completa HTTP o HTTPS.')
                        ->columnSpanFull();
                    continue;
                }
                if ($field['formattable'] ?? false) {
                    $components[] = RichEditor::make('texts.'.$key)->label($field['label'])->json()
                        ->fileAttachments(false)->maxLength(5000)->minHeight('6rem')->maxHeight('16rem')
                        ->toolbarButtons([
                            ['bold', 'italic', 'underline', 'strike', 'textColor'],
                            [ToolbarButtonGroup::make('Tamaño', ['paragraph', 'h6', 'h3', 'h2', 'h1'])->textualButtons(), 'small', 'lead'],
                            ['clearFormatting', 'undo', 'redo'],
                        ])
                        ->tools([
                            RichEditorTool::make('paragraph')->label('Original (100%)')->icon('heroicon-o-bars-3-bottom-left')
                                ->jsHandler('$getEditor()?.chain().focus().setParagraph().run()'),
                            ...array_map(fn (int $level, string $label) => RichEditorTool::make('h'.$level)->label($label)
                                ->icon('heroicon-o-language')->activeKey('heading')->activeOptions(['level' => $level])->toggle()
                                ->jsHandler('$getEditor()?.chain().focus().toggleHeading({ level: '.$level.' }).run()'),
                                [6, 3, 2, 1], ['Pequeño (75%)', 'Grande (125%)', 'Muy grande (150%)', 'Extra grande (200%)']),
                        ])
                        ->textColors(['#1A1A1A' => 'Negro', '#4A5D4E' => 'Verde BD', '#C5A059' => 'Dorado', '#FFFFFF' => 'Blanco'])
                        ->customTextColors()
                        ->helperText('Selecciona palabras para aplicar formato. Tamaño y destacado cambian el bloque; pequeño reduce la selección. Borra todo para ocultarlo.')
                        ->columnSpanFull();
                    continue;
                }
                $input = Textarea::make('texts.'.$key)->label($field['label'])
                    ->required(! ($field['optional'] ?? false))->maxLength(5000)->rows(mb_strlen($field['value']) > 150 ? 4 : 2)
                    ->dehydrateStateUsing(fn (?string $state): string => $state ?? '')
                    ->helperText($field['help'] ?? (($field['optional'] ?? false) ? 'Opcional: déjalo vacío para ocultarlo.' : 'Texto sin HTML. Los cambios se mostrarán al recargar la web.'))
                    ->columnSpanFull();
                $components[] = $input;
            }
            return $components;
        });
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('section')->label('Componente')
                ->formatStateUsing(fn (string $state) => SectionContent::definitions()[$state]['label'] ?? $state),
            TextColumn::make('updated_at')->label('Última actualización')->dateTime('d/m/Y H:i')->sortable(),
        ])->defaultSort('id')->recordActions([
            EditAction::make()->label('Editar textos')
                ->mutateRecordDataUsing(fn (array $data): array => RichTitle::fill($data))
                ->mutateFormDataUsing(fn (array $data, SectionContent $record): array => RichTitle::save($data, $record))
                ->modalHeading(fn (SectionContent $record) => 'Editar: '.(SectionContent::definitions()[$record->section]['label'] ?? $record->section)),
        ]);
    }

    public static function getPages(): array { return ['index' => ManageSectionContents::route('/')]; }
}
