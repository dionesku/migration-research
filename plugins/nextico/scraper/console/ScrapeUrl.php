<?php namespace Nextico\Scraper\Console;

use Illuminate\Console\Command;
use Nextico\Crawler\Classes\Common\Crawler;
use Nextico\Scraper\Classes\DiffBotScraper;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;

class ScrapeUrl extends Command
{
    /**
     * @var string The console command name.
     */
    protected $name = 'scrape-url';

    /**
     * @var string The console command description.
     */
    protected $description = 'Crawl the given url and scrape the content from it';
    
    /**
     * Get the console command arguments.
     * @return array
     */
    protected function getArguments()
    {
        return [
            ['url', InputArgument::REQUIRED, 'The URL to scrape'],
        ];
    }

    /**
     * Execute the console command.
     * @return void
     */
    public function handle()
    {        
        $url = urldecode($this->argument('url'));
        
        $this->info(" Scraping URL: " . $url);
        
        $urls = [
            'http://link.springer.com/10.1007/s11111-006-0028-z', 
            'http://link.springer.com/10.1007/s11111-009-0080-6', 
            'http://link.springer.com/10.1007/s11111-010-0110-4',
            'http://link.springer.com/10.1007/s11111-012-0182-4',
        ];
        
        // perform the scraping 
        $data = DiffBotScraper::scrapeUrls($urls);
        
        $this->info(" URL " . $url . "scraped!\r\n");
    }


}
