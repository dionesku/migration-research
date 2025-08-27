<?php namespace Nextico\Structure\Console;

use Illuminate\Console\Command;
use Nextico\Structure\Classes\Data as DataClass;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;

class UpdateCurentIndexAlias extends Command
{
    /**
     * Sync items from db in elastic search 
     * @var string The console command name.
     */
    protected $name = 'update-current-index-alias';

    /**
     * @var string The console command description.
     */
    protected $description = 'Update the alias "items_bulk" and "items" to point to the current ElasticSearch index and Layer 1 filtered index';

    /**
     * Get the console command options.
     * @return array
     */
    protected function getOptions()
    {
        return [
            ['newIndex', '-i', InputOption::VALUE_REQUIRED, 'The new ES index to alias to'],
        ];
    }
    
    /**
     * Execute the console command.
     * @return void
     */
    public function handle()
    {        
        
        $newIndex = $this->option('newIndex'); 

        if(empty($newIndex)) {
            $this->error('New Index name cannot be null. Please add -i NewIndex option to the command');
            exit();
        }

        $this->info(" Started current index alias update ");
        
        // update tge associtation for items_bulk
        $response = DataClass::updateCurrentIndexAlias($newIndex, 'items_bulk');
        $this->info(json_encode($response, JSON_PRETTY_PRINT));

        // update tge associtation for items (layer 1 filtered version of items_bulk)
        $filters = [
            'term' => [
                'layer_1' => 1
            ]
        ];
        $response = DataClass::updateCurrentIndexAlias($newIndex, 'items', $filters);
        $this->info(json_encode($response, JSON_PRETTY_PRINT));
        
        $this->info(" Finished current index alias update: items_bulk and items now point to " . $newIndex . " \r\n");
    }


}
