<?php

namespace App\Filament\Resources\Articles\Pages;

use App\Enums\ArticleStatus;
use App\Filament\Resources\Articles\ArticleResource;
use App\Models\Article;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListArticles extends ListRecords
{
    protected static string $resource = ArticleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    /**
     * The workflow as the first thing an editor sees.
     *
     * "Overdue" is the one tab that is not a status: scheduled articles whose
     * time has passed but which the scheduler has not promoted. It stays hidden
     * unless something is actually stuck there.
     */
    public function getTabs(): array
    {
        $tabs = [
            'all' => Tab::make('All'),
        ];

        foreach (ArticleStatus::cases() as $status) {
            $count = Article::query()->where('status', $status)->count();

            $tabs[$status->value] = Tab::make($status->getLabel())
                ->icon($status->getIcon())
                ->badge($count > 0 ? $count : null)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', $status));
        }

        $overdue = Article::dueForPublishing()->count();

        if ($overdue > 0) {
            $tabs['overdue'] = Tab::make('Overdue')
                ->badge($overdue)
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->dueForPublishing());
        }

        return $tabs;
    }
}
