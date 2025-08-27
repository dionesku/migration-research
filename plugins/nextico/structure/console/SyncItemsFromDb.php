<?php

namespace Nextico\Structure\Console;

use Illuminate\Console\Command;
use Nextico\Structure\Classes\Import;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;

class SyncItemsFromDb extends Command
{
    /**
     * Sync items from db in elastic search 
     * @var string The console command name.
     */
    protected $name = 'sync-items-from-db';

    /**
     * @var string The console command description.
     */
    protected $description = 'Query the Items from the DB and insert/update them in the ElasticSearch index';

    /**
     * Get the console command options.
     * @return array
     */
    protected function getOptions()
    {
        return [
            ['limit', '-l', InputOption::VALUE_OPTIONAL, 'Limit the number of items to sync. Default: All', null],
            ['skip', '-s', InputOption::VALUE_OPTIONAL, 'Skip this number of items. Default: 0', 0],

            // eg. -src 6 to sync items imported from WoS crawlers 
            ['sourceType', '-e', InputOption::VALUE_OPTIONAL, 'Source_ID to select items from', null],

            // eg. php artisan sync-items-from-db -i 100,215,328
            ['ids', '-i', InputOption::VALUE_OPTIONAL, 'List of item IDs to import, separated by comma.', ''],

            ['fromUpdatedAt',   '-f', InputOption::VALUE_OPTIONAL, 'Select the min updated_at date to process. Format "yyyy-mm-dd HH:ii:ss". Default: null', null],
        ];
    }

    /**
     * Execute the console command.
     * @return void
     */
    public function handle()
    {
        $limit = $this->option('limit', null);
        $sourceType = $this->option('sourceType', null);
        $skip = abs($this->option('skip', 0));
        $ids = str_replace(' ', '', ($this->option('ids', '')));
        $ids = !empty($ids) ? explode(',', $ids) : [];
        $fromUpdatedAt = $this->option('fromUpdatedAt', null);

        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");

        $this->info(" Started ElasticSearch articles sync from DB");

        $whereConditions = [];
        if (!empty($sourceType)) {
            $whereConditions[] = ['source_type', $sourceType];
        }
        if (!empty($fromUpdatedAt)) {
            $whereConditions[] = ['nsi.updated_at', '>=', $fromUpdatedAt];
        }

        // $whereConditions[] = ['recovered_item', 1];

        $return = Import::bulkUpdateItemsES($ids, $limit, $skip, $bar, $whereConditions);

        $this->info(" Finished ElasticSearch articles sync from DB\r\n");
        $this->info(" $return\r\n");

        // update items layer 1 in ES  
        sleep(3);

       $this->call('update-items-layer-one', ['--sourceType' => $sourceType, '--fromUpdatedAt' => $fromUpdatedAt]);
    }
}
