<?php

namespace App\Filament\Resources\Articles\Schemas;

use App\Enums\ArticleStatus;
use App\Models\Article;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class ArticleForm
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
                                TextInput::make('title')
                                    ->required()
                                    ->maxLength(255)
                                    ->columnSpanFull(),

                                Textarea::make('excerpt')
                                    ->rows(3)
                                    ->maxLength(500)
                                    ->helperText('Shown on listing pages and in link previews.')
                                    ->columnSpanFull(),

                                RichEditor::make('body')
                                    ->columnSpanFull(),
                            ]),

                        Section::make('Media')
                            ->description('The lead image, shown at the top of the article and on cards.')
                            ->schema([
                                FileUpload::make('image_path')
                                    ->label('Lead image')
                                    ->image()
                                    ->disk(Article::IMAGE_DISK)
                                    ->directory(Article::IMAGE_DIRECTORY)
                                    ->visibility('public')
                                    ->imageEditor()
                                    ->maxSize(4096)
                                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/avif'])
                                    ->helperText('JPEG, PNG, WebP or AVIF, up to 4 MB.')
                                    ->columnSpanFull(),
                            ]),
                    ]),

                Group::make()
                    ->columnSpan(1)
                    ->schema([
                        Section::make('Publishing')
                            ->schema([
                                Select::make('status')
                                    ->options(fn (?Article $record): array => self::statusOptions($record))
                                    ->default(ArticleStatus::Draft->value)
                                    ->required()
                                    ->live()
                                    ->helperText(fn (?Article $record): ?string => $record?->status === ArticleStatus::Published
                                        ? 'Live now. Set back to draft to take it down.'
                                        : null),

                                DateTimePicker::make('published_at')
                                    ->label('Publish date')
                                    ->seconds(false)
                                    ->native(false)
                                    // Only scheduling genuinely needs a date up front.
                                    // "Published" with an empty date means "now",
                                    // which the model fills in on save.
                                    ->required(fn (Get $get): bool => self::statusFrom($get('status')) === ArticleStatus::Scheduled)
                                    ->helperText(fn (Get $get): ?string => match (self::statusFrom($get('status'))) {
                                        ArticleStatus::Scheduled => 'Must be in the future. The article goes live within a minute of this time.',
                                        ArticleStatus::Published => 'Leave empty to publish right now.',
                                        default => 'Optional while the article is a draft.',
                                    })
                                    ->rules([
                                        fn (Get $get): \Closure => function (string $attribute, $value, \Closure $fail) use ($get): void {
                                            if ($value === null || self::statusFrom($get('status')) !== ArticleStatus::Scheduled) {
                                                return;
                                            }

                                            if (now()->greaterThanOrEqualTo($value)) {
                                                $fail('A scheduled article must be dated in the future. Publish it instead.');
                                            }
                                        },
                                    ]),

                                Toggle::make('is_featured')
                                    ->label('Featured')
                                    ->helperText('Featured articles lead the homepage.'),
                            ]),

                        Section::make('Attribution')
                            ->schema([
                                Select::make('category_id')
                                    ->label('Category')
                                    ->relationship(
                                        'category',
                                        'title',
                                        // "Latest" is a view over every article, not a bucket, so
                                        // nothing may be filed into it.
                                        fn (Builder $query): Builder => $query->assignable()->ordered(),
                                    )
                                    ->required()
                                    ->preload()
                                    ->searchable(),

                                TextInput::make('author')
                                    ->label('Byline')
                                    ->maxLength(255)
                                    ->placeholder('समाचार डेस्क')
                                    ->helperText('Printed on the article. Independent of the account editing it.'),
                            ]),

                        Section::make('URL')
                            ->schema([
                                TextInput::make('slug')
                                    ->disabled()
                                    ->dehydrated(false)
                                    ->placeholder('Stamped when the article is first published')
                                    ->helperText('Fixed once assigned, so live links never break.'),
                            ])
                            ->hidden(fn (?Article $record): bool => $record === null),
                    ]),
            ]);
    }

    /**
     * Only offer statuses the workflow actually allows from here.
     *
     * A new article can start anywhere; an existing one is held to the
     * transition graph on the enum.
     */
    protected static function statusOptions(?Article $record): array
    {
        $statuses = $record === null
            ? ArticleStatus::cases()
            : $record->status->reachableStatuses();

        return collect($statuses)
            ->mapWithKeys(fn (ArticleStatus $status): array => [$status->value => $status->getLabel()])
            ->all();
    }

    /** Form state arrives as a raw string, not an enum. */
    protected static function statusFrom(mixed $value): ?ArticleStatus
    {
        return $value instanceof ArticleStatus
            ? $value
            : ArticleStatus::tryFrom((string) $value);
    }
}
