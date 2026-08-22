<?php

namespace App\Filament\Resources\Articles\Actions;

use App\Enums\ArticleStatus;
use App\Models\Article;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;

/**
 * The editorial workflow, as buttons.
 *
 * Defined once and reused by the table row, the view page and the edit page so
 * that "publish" means the same thing wherever an editor clicks it. Each action
 * asks the enum whether the move is legal, so the graph in
 * {@see ArticleStatus::allowedTransitions()} is the single source of truth.
 */
class ArticleWorkflowActions
{
    /** @return array<int, Action> */
    public static function all(): array
    {
        return [
            self::publish(),
            self::schedule(),
            self::revertToDraft(),
        ];
    }

    public static function publish(): Action
    {
        return Action::make('publish')
            ->label('Publish')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading('Publish this article?')
            ->modalDescription('It becomes visible on the public site immediately.')
            ->visible(fn (Article $record): bool => $record->status->canTransitionTo(ArticleStatus::Published))
            ->action(function (Article $record): void {
                $record->publish();
            })
            ->successNotificationTitle('Article published.');
    }

    public static function schedule(): Action
    {
        return Action::make('schedule')
            ->label('Schedule')
            ->icon(Heroicon::OutlinedClock)
            ->color('warning')
            ->visible(fn (Article $record): bool => $record->status->canTransitionTo(ArticleStatus::Scheduled))
            ->schema([
                DateTimePicker::make('published_at')
                    ->label('Go live at')
                    ->seconds(false)
                    ->native(false)
                    ->required()
                    ->default(fn (Article $record): Carbon => $record->published_at?->isFuture()
                        ? $record->published_at
                        : now()->addHour()->startOfHour())
                    ->rules([
                        fn (): \Closure => function (string $attribute, $value, \Closure $fail): void {
                            if ($value !== null && now()->greaterThanOrEqualTo($value)) {
                                $fail('Pick a time in the future, or publish the article instead.');
                            }
                        },
                    ]),
            ])
            ->action(function (Article $record, array $data): void {
                $record->schedule(Carbon::parse($data['published_at']));
            })
            ->successNotificationTitle('Article scheduled.');
    }

    public static function revertToDraft(): Action
    {
        return Action::make('revertToDraft')
            ->label(fn (Article $record): string => $record->status === ArticleStatus::Published
                ? 'Take down'
                : 'Unschedule')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('gray')
            ->requiresConfirmation()
            ->modalHeading(fn (Article $record): string => $record->status === ArticleStatus::Published
                ? 'Take this article down?'
                : 'Return this article to drafts?')
            // The URL survives a takedown, so an article put back up later keeps
            // the address anyone may already have linked to.
            ->modalDescription('It stops appearing on the public site. Its URL is kept, so republishing restores the same address.')
            ->visible(fn (Article $record): bool => $record->status->canTransitionTo(ArticleStatus::Draft))
            ->action(function (Article $record): void {
                $record->revertToDraft();
            })
            ->successNotificationTitle('Moved back to drafts.');
    }
}
