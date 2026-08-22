<?php

namespace App\Filament\Resources\Articles\Schemas;

use App\Models\Article;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;

class ArticleInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make()
                    ->columnSpan(2)
                    ->schema([
                        Section::make('Content')
                            ->schema([
                                TextEntry::make('title')
                                    ->size(TextSize::Large)
                                    ->weight(FontWeight::Bold)
                                    ->columnSpanFull(),

                                TextEntry::make('excerpt')
                                    ->placeholder('—')
                                    ->columnSpanFull(),

                                TextEntry::make('body')
                                    ->html()
                                    ->placeholder('—')
                                    ->columnSpanFull(),
                            ]),

                        Section::make('Media')
                            ->schema([
                                ImageEntry::make('image_path')
                                    ->label('Lead image')
                                    ->disk(Article::IMAGE_DISK)
                                    ->state(fn (Article $record): ?string => $record->hasManagedImage() ? $record->image_path : null)
                                    ->placeholder('—')
                                    ->columnSpanFull(),

                                // Imported articles point at frontend statics this
                                // app cannot render, so show the path itself.
                                TextEntry::make('image_url')
                                    ->label('Image URL')
                                    ->placeholder('No image')
                                    ->copyable()
                                    ->columnSpanFull(),
                            ]),
                    ]),

                Group::make()
                    ->columnSpan(1)
                    ->schema([
                        Section::make('Publishing')
                            ->schema([
                                TextEntry::make('status')
                                    ->badge(),

                                TextEntry::make('published_at')
                                    ->label('Publish date')
                                    ->dateTime('d M Y, H:i')
                                    ->placeholder('—'),

                                IconEntry::make('is_featured')
                                    ->label('Featured')
                                    ->boolean(),
                            ]),

                        Section::make('Attribution')
                            ->schema([
                                TextEntry::make('category.title')
                                    ->label('Category')
                                    ->badge()
                                    ->color('gray'),

                                TextEntry::make('author')
                                    ->label('Byline')
                                    ->placeholder('—'),

                                TextEntry::make('creator.name')
                                    ->label('Created by')
                                    ->placeholder('—'),
                            ]),

                        Section::make('URL')
                            ->schema([
                                TextEntry::make('public_path')
                                    ->label('Public path')
                                    ->placeholder('Not published yet')
                                    ->copyable(),

                                TextEntry::make('created_at')
                                    ->dateTime('d M Y, H:i'),

                                TextEntry::make('updated_at')
                                    ->label('Last edited')
                                    ->dateTime('d M Y, H:i'),

                                TextEntry::make('deleted_at')
                                    ->label('Deleted')
                                    ->dateTime('d M Y, H:i')
                                    ->visible(fn (Article $record): bool => $record->trashed()),
                            ]),
                    ]),
            ]);
    }
}
