<?php

namespace Nextico\Structure\Console;

use Illuminate\Console\Command;
use Nextico\Structure\Classes\Data as DataClass;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;

class UpdateItemsLayerOne extends Command
{
    /**
     * Sync items from db in elastic search 
     * @var string The console command name.
     */
    protected $name = 'update-items-layer-one';

    /**
     * @var string The console command description.
     */
    protected $description = 'Update items with layer 1 score in ElasticSearch';

    /**
     * Get the console command options.
     * @return array
     */
    protected function getOptions()
    {
        return [
            // eg. -src 6 to sync items imported from WoS crawlers 
            ['sourceType', '-e', InputOption::VALUE_OPTIONAL, 'Source_ID to select items from', null],
            ['fromUpdatedAt',   '-f', InputOption::VALUE_OPTIONAL, 'Select the min updated_at date to process. Format "yyyy-mm-dd HH:ii:ss". Default: null', null],
        ];
    }

    /**
     * Execute the console command.
     * @return void
     */
    public function handle()
    {

        $sourceType = $this->option('sourceType', null);
        $fromUpdatedAt = $this->option('fromUpdatedAt', null);

        $filters = [];
        if ($sourceType > 0) {
            $filters[] = [
                'term' => [
                    'source_type' => $sourceType,
                ],
            ];
        }
        if ($fromUpdatedAt > 0) {
            $filters[] = [
                'range' => [
                    'updated_at' => [
                        'gte' => $fromUpdatedAt,
                    ],
                ],
            ];
        }

        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");

        $this->info(" Started Items Layer 1 update ");

        $bar->start();

        // update ALL items layer 1 score to 0 (reset)
        DataClass::bulkUpdateItemsLayerOne($filters);

        $this->info(" Finished Items Layer 1 update\r\n");

        // sync Layer 1 back from ES to MySql 
        sleep(3);
        $this->call('update-items-layer-one-to-db', ['--sourceType' => $sourceType, '--fromUpdatedAt' => $fromUpdatedAt]);
    }
}
