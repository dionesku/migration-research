<?php namespace Nextico\Scraper\Console;

use Illuminate\Console\Command;
use Nextico\Scraper\Classes\DiffBotScraper;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;

class ScrapeDbWithDiffbot extends Command
{
    /**
     * @var string The console command name.
     */
    protected $name = 'scrape-db-with-diffbot';

    /**
     * @var string The console command description.
     */
    protected $description = 'Query the _items_index_data table and parse the urls there through Diffbot';
    
    /**
     * Get the console command arguments.
     * @return array
     */
    protected function getArguments()
    {
        return [
            ['urlDomain', InputArgument::REQUIRED, 'The main domain to crawl'],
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
        $urlDomain = $this->argument('urlDomain');
        $totalLimit = $this->argument('totalLimit');
        $throttle = $this->option('throttle', 5);
        
        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%");
        
        $this->info(" Started Diffbot scraping of DB urls");
        
        // perform the scraping 
        $scraper = new DiffBotScraper();
        $data = $scraper->scrapeItemsIndexData($urlDomain, $totalLimit, $throttle, $bar);
        
        $this->info(" Finished Diffbot scraping of DB urls!\r\n");
    }


}
