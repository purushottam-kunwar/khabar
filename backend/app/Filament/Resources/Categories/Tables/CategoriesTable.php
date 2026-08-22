<?php

namespace App\Filament\Resources\Categories\Tables;

use App\Models\Category;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            // Sections are few and hand-ordered, so drag-to-reorder beats
            // typing sort numbers into a form.
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->paginated(false)
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withCount('articles'))
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Category $record): ?string => $record->nepali_title),

                TextColumn::make('slug')
                    ->searchable()
                    ->badge()
                    ->color('gray')
                    ->copyable(),

                TextColumn::make('articles_count')
                    ->label('Articles')
                    ->badge()
                    ->color(fn (int $state): string => $state > 0 ? 'primary' : 'gray')
                    ->sortable(),

                IconColumn::make('is_virtual')
                    ->label('Virtual')
                    ->boolean()
                    ->tooltip(fn (Category $record): ?string => $record->is_virtual
                        ? 'A view over other articles; nothing is filed into it.'
                        : null),

                TextColumn::make('description')
                    ->limit(60)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_virtual')
                    ->label('Virtual sections'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                // The foreign key restricts deleting a section that is in use,
                // which would surface as a raw SQL error. Say it in words, and
                // point at the count the editor can already see.
                DeleteAction::make()
                    ->disabled(fn (Category $record): bool => $record->articles()->exists())
                    ->tooltip(fn (Category $record): ?string => $record->articles()->exists()
                        ? 'Move or delete its articles first.'
                        : null),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
