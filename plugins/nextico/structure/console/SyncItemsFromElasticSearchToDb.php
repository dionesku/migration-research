<?php

namespace Nextico\Structure\Console;

use Illuminate\Console\Command;
use Nextico\Structure\Classes\Data as DataClass;
use Symfony\Component\Console\Input\InputOption;

class SyncItemsFromElasticSearchToDb extends Command
{
    /**
     * Sync items from db in elastic search 
     * @var string The console command name.
     */
    protected $name = 'sync-items-from-elastic-search-to-db';

    /**
     * @var string The console command description.
     */
    protected $description = 'Find items that are in Elasticsearch DB but not in Mysql DB and sync them back to Mysql DB';
        /**
     * Get the console command options.
     * @return array
     */
    protected function getOptions()
    {
        return [
            ['skip', '-s', InputOption::VALUE_OPTIONAL, 'Skip this number of items. Default: 0'],
        ];
    }

    /**
     * Execute the console command.
     * @return void
     */
    public function handle()
    {
        $skip = abs($this->option('skip')) ?: 0;

        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");

        $this->info(" Started articles sync from ElasticSearch to DB");

        $filters = [];

        DataClass::bulkSyncItemsFromElasticSearchToDb($bar, $filters, $skip);

        $this->info(" Finished articles sync from ElasticSearch to DB");
    }
}
