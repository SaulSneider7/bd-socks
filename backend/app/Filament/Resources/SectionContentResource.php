<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SectionContentResource\Pages\ManageSectionContents;
use App\Models\SectionContent;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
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
                $components[] = Textarea::make('texts.'.$key)->label($field['label'])
                    ->required()->maxLength(5000)->rows(mb_strlen($field['value']) > 150 ? 4 : 2)
                    ->helperText('Texto sin HTML. Los cambios se mostrarán al recargar la web.')
                    ->columnSpanFull();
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
            EditAction::make()->label('Editar textos')->modalHeading(fn (SectionContent $record) => 'Editar: '.(SectionContent::definitions()[$record->section]['label'] ?? $record->section)),
        ]);
    }

    public static function getPages(): array { return ['index' => ManageSectionContents::route('/')]; }
}
