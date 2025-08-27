<?php namespace Nextico\Crawler\Console;

use Illuminate\Console\Command;
use Nextico\Crawler\Controllers\Importers;
use Nextico\Crawler\Models\Importer as ImporterModel;
use Symfony\Component\Console\Input\InputArgument;

class ExecuteImporter extends Command
{
    /**
     * @var string The console command name.
     */
    protected $name = 'execute-importer';

    /**
     * @var string The console command description.
     */
    protected $description = 'Run one of the Importers defined in backend > crawler > importers. Need to pass the importer id as argument';
    
    /**
     * Get the console command arguments.
     * @return array
     */
    protected function getArguments()
    {
        return [
            ['importerId', InputArgument::REQUIRED, 'The ID of the Importer'],
        ];
    }
    
    /**
     * Execute the console command.
     * @return void
     */
    public function handle()
    {
        
        /*
        $bar = $this->output->createProgressBar();
        $bar->start($max); 
        $bar->advance($x);
        $bar->setProgress($x);
        /**/
        
        
        $importerId = $this->argument('importerId');

        if(empty($importerId)) {
            return $this->errror('You need to specify an importer ID!');
        }

        $importers = new Importers;
        $bar = $this->output->createProgressBar();

        
        $this->info("\r\n\r Starting import for Importer ID: " . $importerId . "");
            
        $resCount = $importers->onImportData($importerId, true, $bar);
            
        return $this->info("\r\n Finished import for Importer ID: " . $importerId . "\r\nImported " . $resCount . " items!");
        
    }

    
}
