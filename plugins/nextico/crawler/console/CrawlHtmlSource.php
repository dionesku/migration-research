<?php namespace Nextico\Crawler\Console;

use Illuminate\Console\Command;
use Nextico\Crawler\Models\Source as SourceModel;
use Nextico\Crawler\Controllers\Sources as SourcesController;

use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Run import from the given html source 
 * through Nextico\Crawler\Controllers\Sources::onImportItems()
 * 
 */
class CrawlHtmlSource extends Command
{
    /**
     * @var string The console command name.
     */
    protected $name = 'crawl-html-source';

    /**
     * @var string The console command description.
     */
    protected $description = 'Run import from the given html source through Nextico\Crawler\Controllers\Sources::onImportItems()';

    /**
     * Get the console command arguments.
     * @return array
     */
    protected function getArguments()
    {
        return [
            ['sourceId', InputArgument::REQUIRED, 'The ID of the HTML Source Crawler'],
        ];
    }

    /**
     * Get the console command options.
     * @return array
     */
    protected function getOptions()
    {
        return [
            // usefull when you already crawled some items and want to start right pass them 
            ['startFrom', null, InputOption::VALUE_OPTIONAL, 'Start from Nth item in the list - skip first N-1', false],
        ];
    }

    /**
     * Execute the console command.
     * @return void
     */
    public function handle()
    {
        $sourceId = $this->argument('sourceId');

        if(!$sourceId || !$source = SourceModel::find($sourceId)) {
            $this->error(" Invalid HTML Source ID specified : " . $sourceId);    
            return false;
        }

        $options = [];
        if($this->option('startFrom')) {
            $options['_start_from'] = $this->option('startFrom');
        }


        $this->info(" Crawling the HTML Source: " . $sourceId);
        
        // perform the crawlling 
        $sourcesController = new SourcesController();
        $sourcesController->onImportItems($sourceId, $options, false, $this->output);
        
    }


}
