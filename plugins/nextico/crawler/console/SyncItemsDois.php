<?php namespace Nextico\Crawler\Console;

use Illuminate\Console\Command;
use Nextico\Crawler\Controllers\Crawlers as CrawlersController;

class SyncItemsDois extends Command
{
    /**
     * @var string The console command name.
     */
    protected $name = 'sync-items-dois';

    /**
     * @var string The console command description.
     */
    protected $description = 'Inserts the DOI codes from _items table that are not in _items_index_data table yet';

    /**
     * Execute the console command.
     * @return void
     */
    public function handle()
    {
        $return = CrawlersController::syncItemsDois();
        
        $this->info("\r\n " . $return . "\r\n");
    }


}
