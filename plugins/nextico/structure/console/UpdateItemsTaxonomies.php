<?php namespace Nextico\Structure\Console;

use Illuminate\Console\Command;
use Nextico\Structure\Controllers\ItemsBase as ItemsBaseController;
// use Nextico\Structure\Models\Taxonomy as TaxonomyModel;
use Nextico\Structure\Classes\Taxonomies as TaxonomiesClass;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;

class UpdateItemsTaxonomies extends Command
{
    /**
     * Sync items from db in elastic search 
     * @var string The console command name.
     */
    protected $name = 'update-items-taxonomies';

    /**
     * @var string The console command description.
     */
    protected $description = 'Update items taxonomies array field in ElasticSearch';
    
    /**
     * Get the console command options.
     * @return array
     */
    protected function getOptions()
    {
        return [
            // must be Taxonomy or IntegrationTaxonomy
            ['modelClass', '-m', InputOption::VALUE_REQUIRED, 'The TaxonomyModel Alias for taxonomy to sync. Default: Taxonomy', 'Taxonomy'],

            ['taxonomyId', '-t', InputOption::VALUE_OPTIONAL, 'The ID of the taxonomy to sync. Default: All', null],

            ['crawlerId', '-c', InputOption::VALUE_OPTIONAL, 'Crawler ID. If specified, only the items imported through this crawler will be taxonomised. Default: all', null],

            // eg. -src 6 to sync items imported from WoS crawlers 
            ['sourceType', '-e', InputOption::VALUE_OPTIONAL, 'Source_ID to select items from', null],

            ['skip', '-s', InputOption::VALUE_OPTIONAL, 'Skip this number of taxonomies. Default: 0', 0],

            // eg. php artisan sync-items-from-db -i 100,215,328
            ['itemIds', '-i', InputOption::VALUE_OPTIONAL, 'List of item IDs to taxonomise, separated by comma.', ''],

            ['fromUpdatedAt',   '-f', InputOption::VALUE_OPTIONAL, 'Select the min updated_at date to process. Format "yyyy-mm-dd HH:ii:ss". Default: null', null],
        ];
    }

    /**
     * Execute the console command.
     * @return void
     */
    public function handle()
    {        
        $filters = [];

        $modelClass = 'Nextico\\Structure\\Models\\' . $this->option('modelClass', 'Taxonomy');

        $taxonomyId = $this->option('taxonomyId', null);
        $skip = abs($this->option('skip', 0));

        $itemIds = str_replace(' ', '', ($this->option('itemIds', '')));
        $itemIds = !empty($itemIds) ? explode(',', $itemIds) : [];

        $fromUpdatedAt = $this->option('fromUpdatedAt', null);

        $crawlerId = $this->option('crawlerId', null);
        if($crawlerId > 0) {
            $filters[] = [
                'term' => [
                    'crawler_id' => $crawlerId,
                ],
            ];
        }

        $sourceType = $this->option('sourceType', null);
        if($sourceType > 0) {
            $filters[] = [
                'term' => [
                    'source_type' => $sourceType,
                ],
            ];
        }

        $sourceType = $this->option('sourceType', null);

        if(!empty($itemIds)) {
            $filters[] = [
                'ids' => [
                    'values' => $itemIds,
                ],
            ];
        }

        // $filters[] = [
        //     'term' => [
        //         'recovered_item' => 1,
        //     ],
        // ];

        if ($fromUpdatedAt) {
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
        
        $this->info(" Started Items Taxonomies update ");
        
        if($taxonomyId) {
            $taxonomies[] = $taxonomyId;
            $deletePreviousData = true;
        }
        else {
            $taxonomies = [];
            $deletePreviousData = false;
        }

        TaxonomiesClass::$modelClass = $modelClass;
        $return = TaxonomiesClass::bulkUpdateItemsTaxonomies($taxonomies, $filters, $deletePreviousData, $skip, $bar);
        
        $this->info(" Finished Items Taxonomies update\r\n");
    }


}
