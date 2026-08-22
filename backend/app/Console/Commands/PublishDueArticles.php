<?php

namespace App\Console\Commands;

use App\Models\Article;
use Illuminate\Console\Command;

/**
 * Promotes scheduled articles whose publish time has arrived.
 *
 * Scheduling only records an intent — no part of the app flips the status on
 * its own. Between the scheduled moment and this command running, an article
 * matches neither `published()` nor `scheduled()`, so it is invisible to the
 * public site. Run it every minute.
 */
class PublishDueArticles extends Command
{
    protected $signature = 'articles:publish-due';

    protected $description = 'Publish scheduled articles whose publish time has passed';

    public function handle(): int
    {
        $due = Article::dueForPublishing()->get();

        foreach ($due as $article) {
            $article->publish();

            $this->line("Published [{$article->id}] {$article->title}");
        }

        $this->info(match ($due->count()) {
            0 => 'Nothing was due.',
            1 => 'Published 1 article.',
            default => "Published {$due->count()} articles.",
        });

        return self::SUCCESS;
    }
}
