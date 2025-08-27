<?php namespace Nextico\Scraper;

use System\Classes\PluginBase;

class Plugin extends PluginBase
{
    
    /**
     * @var array Plugin dependencies
     */
    public $require = [
        'Nextico.Structure',
        'Nextico.Crawler',
    ];
    
    public function boot() {
        parent::boot();
    }
    
    /**
     * Register commands and other things
     *
     * @return void
     */
    public function register()
    {
        // Register console commands
        $this->registerConsoleCommand('scrape-url', 'Nextico\Scraper\Console\ScrapeUrl');
        $this->registerConsoleCommand('scrape-db-with-diffbot', 'Nextico\Scraper\Console\ScrapeDbWithDiffbot');
        $this->registerConsoleCommand('scrape-db-with-scopus', 'Nextico\Scraper\Console\ScrapeDbWithScopus');
        
    }
    
    public function registerComponents()
    {
    }

    public function registerSettings()
    {
    }
}
