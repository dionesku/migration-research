<?php namespace Nextico\Crawler\Console;

use Illuminate\Console\Command;
use Nextico\Crawler\Controllers\Crawlers as CrawlersController;

class CrawlDoiApi extends Command
{
    /**
     * @var string The console command name.
     */
    protected $name = 'crawl-doi-api';

    /**
     * @var string The console command description.
     */
    protected $description = 'Look in _items_index_data for items that have DOI but no doi_api_data and crawl the DOI API for them';

    /**
     * Execute the console command.
     * @return void
     */
    public function handle()
    {
        
        // sync the dois first 
        $this->call('sync-items-dois');
        
        $this->info(" Crawling DOIs API:");
        
        // perform the crawlling 
        $return = CrawlersController::crawlDoiApi($this->output);
        
        $this->info(" " . $return . "\r\n");
    }


}
