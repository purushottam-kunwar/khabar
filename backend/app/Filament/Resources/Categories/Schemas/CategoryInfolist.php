<?php

namespace App\Filament\Resources\Categories\Schemas;

use App\Models\Category;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CategoryInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->schema([
                        TextEntry::make('title'),

                        TextEntry::make('nepali_title')
                            ->label('Nepali title')
                            ->placeholder('—'),

                        TextEntry::make('slug')
                            ->badge()
                            ->color('gray')
                            ->copyable(),

                        TextEntry::make('sort_order')
                            ->label('Position')
                            ->numeric(),

                        TextEntry::make('description')
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ]),

                Section::make('Behaviour')
                    ->schema([
                        IconEntry::make('is_virtual')
                            ->label('Virtual section')
                            ->boolean(),

                        TextEntry::make('articles_count')
                            ->label('Articles filed here')
                            ->state(fn (Category $record): int => $record->articles()->count()),
                    ]),
            ]);
    }
}
