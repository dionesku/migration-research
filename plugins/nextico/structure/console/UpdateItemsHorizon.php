<?php namespace Nextico\Structure\Console;

use Illuminate\Console\Command;
use Nextico\Structure\Classes\Data as DataClass;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;

class UpdateItemsHorizon extends Command
{
    /**
     * Update items horizon_2020 association 
     * @var string The console command name.
     */
    protected $name = 'update-items-horizon';

    /**
     * @var string The console command description.
     */
    protected $description = 'Update items with horizon_2020 => 1 field in ElasticSearch';

    /**
     * Get the console command options.
     * @return array
     */
    protected function getOptions()
    {
        return [
            // eg. -src 6 to sync items imported from WoS crawlers 
            ['sourceType', '-e', InputOption::VALUE_OPTIONAL, 'Source_ID to select items from', null],
        ];
    }
    
    /**
     * Execute the console command.
     * @return void
     */
    public function handle()
    {        
        $filters = [];
        
        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");
        
        $this->info(" Started Items Horizon 2020 update ");

        $bar->start();
        
        // update ALL items Horizon 2020 score to 1 
        DataClass::bulkUpdateItemsHorizon2020($filters);
        
        $this->info(" Finished Items Horizon 2020 update\r\n");
        
    }


}
