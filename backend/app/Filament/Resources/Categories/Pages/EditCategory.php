<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Filament\Resources\Categories\CategoryResource;
use App\Models\Category;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditCategory extends EditRecord
{
    protected static string $resource = CategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            // Mirrors the guard on the table row: the foreign key would reject
            // this with a SQL error, so refuse it in words instead.
            DeleteAction::make()
                ->disabled(fn (Category $record): bool => $record->articles()->exists())
                ->tooltip(fn (Category $record): ?string => $record->articles()->exists()
                    ? 'Move or delete its articles first.'
                    : null),
        ];
    }
}
