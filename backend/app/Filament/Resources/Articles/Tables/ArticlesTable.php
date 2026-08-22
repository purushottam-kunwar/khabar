<?php

namespace App\Filament\Resources\Articles\Tables;

use App\Enums\ArticleStatus;
use App\Filament\Resources\Articles\Actions\ArticleWorkflowActions;
use App\Models\Article;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ArticlesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            // Newest work first: an editor opening this screen is nearly always
            // looking for what was touched most recently, not the archive.
            ->defaultSort('updated_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('category'))
            ->columns([
                ImageColumn::make('image_path')
                    ->label('')
                    ->disk(Article::IMAGE_DISK)
                    ->imageWidth(64)
                    ->imageHeight(40)
                    // Imported articles reference static files shipped with the
                    // frontend, which this app cannot serve. Leave those blank
                    // rather than rendering a broken thumbnail.
                    ->state(fn (Article $record): ?string => $record->hasManagedImage() ? $record->image_path : null),

                TextColumn::make('title')
                    ->searchable()
                    ->sortable()
                    ->wrap()
                    ->limit(70)
                    ->description(fn (Article $record): ?string => $record->slug),

                TextColumn::make('category.title')
                    ->label('Category')
                    ->badge()
                    ->color('gray')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('status')
                    ->badge()
                    ->sortable(),

                IconColumn::make('is_featured')
                    ->label('Featured')
                    ->boolean()
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('published_at')
                    ->label('Publish date')
                    ->dateTime('d M Y, H:i')
                    ->placeholder('—')
                    ->sortable()
                    // A date in the future on a scheduled article is the whole
                    // point; on anything else it is a mistake worth seeing.
                    ->color(fn (Article $record): ?string => $record->published_at?->isFuture()
                        && $record->status !== ArticleStatus::Scheduled ? 'danger' : null),

                TextColumn::make('author')
                    ->label('Byline')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')
                    ->label('Last edited')
                    ->dateTime('d M Y, H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(ArticleStatus::class)
                    ->multiple(),

                SelectFilter::make('category')
                    ->relationship('category', 'title', fn (Builder $query): Builder => $query->assignable()->ordered())
                    ->searchable()
                    ->preload(),

                TernaryFilter::make('is_featured')
                    ->label('Featured'),

                Filter::make('due')
                    ->label('Overdue to publish')
                    ->toggle()
                    // Surfaces anything the scheduler should have picked up but
                    // has not — the one state that is invisible to the public
                    // site without anyone having chosen it.
                    ->query(fn (Builder $query): Builder => $query->dueForPublishing()),

                TrashedFilter::make(),
            ])
            ->persistFiltersInSession()
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                    ...ArticleWorkflowActions::all(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
