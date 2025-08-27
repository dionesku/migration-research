<?php

namespace Nextico\Crawler;

use Event;
use System\Classes\PluginBase;

class Plugin extends PluginBase
{

    public function boot()
    {
        parent::boot();
    }

    /**
     * Register commands and other things
     *
     * @return void
     */
    public function register()
    {
        // Register console command to clear custom cache
        $this->registerConsoleCommand('nextico.apicache', 'Nextico\Crawler\Console\ApiCache');
        $this->registerConsoleCommand('sync-items-dois', 'Nextico\Crawler\Console\SyncItemsDois');
        $this->registerConsoleCommand('crawl-doi-api', 'Nextico\Crawler\Console\CrawlDoiApi');
        $this->registerConsoleCommand('execute-api-crawler', 'Nextico\Crawler\Console\ExecuteApiCrawler');
        $this->registerConsoleCommand('execute-api-crawler-bulk', 'Nextico\Crawler\Console\ExecuteApiCrawlerBulk');
        $this->registerConsoleCommand('execute-wos-api-crawler-bulk', 'Nextico\Crawler\Console\ExecuteWosApiCrawlerBulk');
        $this->registerConsoleCommand('crawl-html-source', 'Nextico\Crawler\Console\CrawlHtmlSource');
        $this->registerConsoleCommand('execute-importer', 'Nextico\Crawler\Console\ExecuteImporter');
        $this->registerConsoleCommand('import-items-from-dois', 'Nextico\Crawler\Console\ImportItemsFromDois');
        $this->registerConsoleCommand('import-items-from-bulk-dois', 'Nextico\Crawler\Console\ImportItemsFromBulkDois');
        $this->registerConsoleCommand('wos-get-available-items-by-year', 'Nextico\Crawler\Console\WoSGetAvailableItemsByYear');
        $this->registerConsoleCommand('wos-preview-item', 'Nextico\Crawler\Console\WosPreviewItem');
        $this->registerConsoleCommand('wos-convert-xml-to-json', 'Nextico\Crawler\Console\WosConvertXMLToJSON');
    }

    /**
     * Registers any front-end components implemented in this plugin.
     *
     * @return array
     */
    public function registerComponents()
    {

        return [
            'Nextico\Crawler\Components\Crawlers' => 'crawlersList',
        ];
    }

    public function registerSettings()
    {
    }

    public function registerListColumnTypes()
    {
        return [
            'total_crawler_items' => ['Nextico\Crawler\Controllers\Crawlers', 'getTotalCrawlerItems'],
            'total_crawler_layer_one_items' => ['Nextico\Crawler\Controllers\Crawlers', 'getTotalCrawlerLayerOneItems'],
            'last_run_crawler_items' => ['Nextico\Crawler\Controllers\Crawlers', 'getLastRunCrawlerItems'],
            'last_run_crawler_layer_one_items' => ['Nextico\Crawler\Controllers\Crawlers', 'getLastRunCrawlerLayerOneItems'],
        ];
    }

    public function registerSchedule($schedule)
    {
        $schedule->command('import-items-from-bulk-dois')->everyMinute();
    }
    
}
