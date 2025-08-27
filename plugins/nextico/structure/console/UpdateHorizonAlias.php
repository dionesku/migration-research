<?php namespace Nextico\Structure\Console;

use October\Rain\Support\Facades\Config;
use Illuminate\Console\Command;
use Nextico\Structure\Classes\Data as DataClass;
use Symfony\Component\Console\Input\InputOption;

class UpdateHorizonAlias extends Command
{
    /**
     * Updaste the alias name for the Horizon 2020 items 
     * @var string The console command name.
     */
    protected $name = 'update-horizon-alias';

    /**
     * @var string The console command description.
     */
    protected $description = 'Updaste the alias name for the Horizon 2020 items to point to the current ElasticSearch items alias and horizon_2020 filtered index';

    /**
     * Get the console command options.
     * @return array
     */
    protected function getOptions()
    {
        return [
            ['newAlias', '-a', InputOption::VALUE_REQUIRED, 'The new ES Horizon alias'],
        ];
    }
    
    /**
     * Execute the console command.
     * @return void
     */
    public function handle()
    {        
        
        $newAlias = $this->option('newAlias'); 

        if(empty($newAlias)) {
            $this->error('New Horizon 2020 Alias name cannot be null. Please add -a newAlias option to the command');
            exit();
        }

        $this->info(" Started current alias update ");

        // update tge associtation for horizon_2020 items (horizon_2020 filtered version of items)
        $filters = [
            'term' => [
                'horizon_2020' => 1,
            ],
        ];

        $currentFullIndex = Config::get('nextico.structure::current_items_bulk_index_name');

        $response = DataClass::updateCurrentIndexAlias($currentFullIndex, $newAlias, $filters);
        $this->info(json_encode($response, JSON_PRETTY_PRINT));
        
        $this->info(" Finished Horizon 2020 Alias update! \r\n");
    }


}
