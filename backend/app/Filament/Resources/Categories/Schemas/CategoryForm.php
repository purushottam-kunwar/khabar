<?php

namespace App\Filament\Resources\Categories\Schemas;

use App\Models\Category;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            // Suggest a slug while the section is new. Once it
                            // exists the slug is a live URL, so stop touching it.
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Set $set, ?string $state, ?Category $record): void {
                                if ($record === null && filled($state)) {
                                    $set('slug', Str::slug($state));
                                }
                            }),

                        TextInput::make('slug')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->rules(['alpha_dash'])
                            ->helperText(fn (?Category $record): string => $record === null
                                ? 'Used in the section URL.'
                                : 'Changing this moves the section URL and breaks existing links.'),

                        TextInput::make('nepali_title')
                            ->label('Nepali title')
                            ->maxLength(255)
                            ->placeholder('राष्ट्रिय'),

                        TextInput::make('sort_order')
                            ->required()
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->maxValue(65535)
                            ->helperText('Lower numbers appear first in the navigation.'),

                        Textarea::make('description')
                            ->rows(3)
                            ->maxLength(1000)
                            ->columnSpanFull(),
                    ]),

                Section::make('Behaviour')
                    ->schema([
                        Toggle::make('is_virtual')
                            ->label('Virtual section')
                            // Flipping this on would strand every article already
                            // filed here, since the article form only offers
                            // assignable sections.
                            ->disabled(fn (?Category $record): bool => $record !== null && $record->articles()->exists())
                            ->helperText(fn (?Category $record): string => $record !== null && $record->articles()->exists()
                                ? 'Locked: this section already holds articles, so it cannot become virtual.'
                                : 'A virtual section is a view over other articles — like "Latest" — rather than a bucket. Nothing can be filed into it.'),
                    ]),
            ]);
    }
}
