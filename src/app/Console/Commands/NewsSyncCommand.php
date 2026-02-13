<?php

namespace App\Console\Commands;

use App\Jobs\SyncNewsSourceJob;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class NewsSyncCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'news:sync {--source= : Sync only a specific source (newsapi,guardian,bbc)} {--since= : YYYY-MM-DD}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync news articles from external sources';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $source = $this->option('source');
        $sinceStr = $this->option('since');
        $since = $sinceStr ? Carbon::parse($sinceStr) : null;

        $sources = $source ? [$source] : ['newsapi', 'guardian', 'bbc'];

        foreach ($sources as $s) {
            $this->info("Dispatching sync job for: {$s}");
            SyncNewsSourceJob::dispatch($s, $since);
        }

        $this->info('Jobs dispatched successfully.');
    }
}
