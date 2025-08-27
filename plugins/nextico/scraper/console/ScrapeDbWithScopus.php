<?php namespace Nextico\Scraper\Console;

use Illuminate\Console\Command;
use Nextico\Scraper\Classes\ScopusScraper;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;

class ScrapeDbWithScopus extends Command
{
    /**
     * @var string The console command name.
     */
    protected $name = 'scrape-db-with-scopus';

    /**
     * @var string The console command description.
     */
    protected $description = 'Query the _items_index_data table and parse the urls there through Scopus';
    
    /**
     * Get the console command arguments.
     * @return array
     */
    protected function getArguments()
    {
        return [
            ['totalLimit', InputArgument::OPTIONAL, 'Limit the total number of urls parsed. Ommit to parse all.', null],
        ];
    }
    
    /**
     * Get the console command options.
     * @return array
     */
    protected function getOptions()
    {
        return [
            ['throttle', '-t', InputOption::VALUE_OPTIONAL, 'Number of parallel requests to send. Default: 5', 5],
        ];
    }

    /**
     * Execute the console command.
     * @return void
     */
    public function handle()
    {        
        $totalLimit = $this->argument('totalLimit');
        $throttle = $this->option('throttle', 5);
        
        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%");
        
        $this->info(" Started Scopus scraping of DB urls");
        
        // perform the scraping 
        $scraper = new ScopusScraper();
        $data = $scraper->scrapeItemsIndexData($totalLimit, $throttle, $bar);
        
        $this->info(" Finished Scopus scraping of DB urls!\r\n");
    }


}
