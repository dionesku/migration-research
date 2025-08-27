<?php namespace Nextico\Structure\Console;

use ApplicationException;
use Config;
use Illuminate\Console\Command;
use Nextico\Structure\Classes\Wos as WosClass;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;

class WosUpdateCitationsCount extends Command
{
    
    /**
     * Call the WoS AMR Light API and get the citations count 
     * for layer 1 items and update them in DB and ES 
     * 
     * @var string The console command name.
     */
    protected $name = 'wos-update-citations-count';

    /**
     * @var string The console command description.
     */
    protected $description = 'Call the WoS AMR Light API and get the citations count for layer 1 items and update them in DB and ES';

    /**
     * Get the console command options.
     * @return array
     */
    protected function getOptions()
    {
        return [
            ['skip', '-s', InputOption::VALUE_OPTIONAL, 'Skip this number of items. Default: 0', 0],
        ];
    }
    
    /**
     * Execute the console command.
     * @return void
     */
    public function handle()
    {        
        $skip = abs($this->option('skip', 0));

        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");

        $wosClass = new WosClass;
        $wosClass->updateWosCitationsCount(null, $skip, $bar);


        return $this->info(" Finished updating WoS citations count!");
    }

}
