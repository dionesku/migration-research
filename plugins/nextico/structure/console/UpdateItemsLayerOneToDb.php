<?php

namespace Nextico\Structure\Console;

use Illuminate\Console\Command;
use Nextico\Structure\Classes\Data as DataClass;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;

class UpdateItemsLayerOneToDb extends Command
{
    /**
     * Sync sync layer_1 value from ES to MySQL db  
     * @var string The console command name.
     */
    protected $name = 'update-items-layer-one-to-db';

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

        $this->info(" Sync items Layer 1 from ES to MySQL DB");

        // Sync sync layer_1 value from ES to MySQL db
        $layerOneItems = DataClass::bulkSyncItemsLayerOneToDb($bar, $filters);

        $this->info(" Finished syncing " . $layerOneItems . " Layer 1 Items from ES to MySQL DB\r\n");
    }
}
