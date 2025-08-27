<?php namespace Nextico\Structure\Console;

use DB;
use ApplicationException;
use Box\Spout\Reader\ReaderFactory;
use Box\Spout\Common\Type;
use Illuminate\Console\Command;
use Nextico\Structure\Models\ItemBase as ItemBaseModel;
use Nextico\Structure\Models\EurlibItem as EurlibItemModel;
use October\Rain\Database\Collection;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;




class EurlibSyncItemsToDb extends Command
{
    
    /**
     * Sync abstracts and citations count from nextico_structure_eurlib_items to nextico_structure_items 
     * run it like this: php artisan eurlib-sync-items-to-db 
     * 
     * @var string The console command name.
     */
    protected $name = 'eurlib-sync-items-to-db';

    /**
     * @var string The console command description.
     */
    protected $description = 'Import EUR Lib items from XML files';
    
    /**
     * Execute the console command.
     * @return void
     */
    public function handle()
    {        
        
        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");

        $this->info(" Started syncing the items table from EUR Lib table ");

        $bar->start();

        // sync the abstracts 
        $abstractsUpdated = Db::update('update nextico_structure_items nsi, nextico_structure_eurlib_items nsei set nsi.abstract = nsei.abstract where nsi.doi = nsei.doi and nsei.abstract <> "" and nsei.abstract is not null');
        $this->info(" Synced $abstractsUpdated EUR Lib items abstracts ");

        // sync the citations count 
        $citationsUpdated = Db::update('update nextico_structure_items nsi, nextico_structure_eurlib_items nsei set nsi.citations_count = nsei.citations_count where nsi.doi = nsei.doi');
        $this->info(" Synced $citationsUpdated EUR Lib items citations_count ");
        
        $bar->finish();

        return $this->info(" Finished syncing EUR Lib items ");

        return false;
    }


}
