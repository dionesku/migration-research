<?php namespace Nextico\Structure\Console;

use ApplicationException;
use Config;
use Illuminate\Console\Command;
use Nextico\Structure\Classes\Wos as WosClass;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;

class WosUCopyCitationsCountToEs extends Command
{
    
    /**
     * Copy the WoS citations count values from MySql to ElasticSearch  
     * 
     * @var string The console command name.
     */
    protected $name = 'wos-copy-citations-count-to-es';

    /**
     * @var string The console command description.
     */
    protected $description = 'Copy the WoS citations count values from MySql to ElasticSearch';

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
        $wosClass->copyWosCitationsCountToEs(null, $skip, $bar);


        return $this->info(" Finished updating WoS citations count!");
    }

}
