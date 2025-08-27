<?php namespace Nextico\Crawler\Console;

use Illuminate\Console\Command;
use Nextico\Crawler\Classes\Common\Crawler;
use Nextico\Crawler\Controllers\Crawlers as CrawlersController;
use Nextico\Crawler\Models\Crawler as CrawlerModel;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class ExecuteApiCrawler extends Command
{
    /**
     * @var string The console command name.
     */
    protected $name = 'execute-api-crawler';

    /**
     * @var string The console command description.
     */
    protected $description = 'Run one of the crawlers defined in backend > crawler > crawlers. Need to pass the crawler id as argument';
    
    /**
     * Get the console command arguments.
     * @return array
     */
    protected function getArguments()
    {
        return [
            ['crawlerId', InputArgument::REQUIRED, 'The ID of the API Crawler'],
        ];
    }
    
    /**
     * Get the console command options.
     * @return array
     */
    protected function getOptions()
    {
        return [
            ['parseData', null, InputOption::VALUE_OPTIONAL, 'Weather to parse the result to items or return the full API response', false],
            ['importData', null, InputOption::VALUE_OPTIONAL, 'Weather to import the data for the current page', false],
            ['fullCrawl', null, InputOption::VALUE_OPTIONAL, 'Weather do the full crawl and import the data for all pages', false],
            ['rows', null, InputOption::VALUE_OPTIONAL, 'Change the number of rows configured in crawler that are requested from the API', null],
            ['forceRestart', null, InputOption::VALUE_OPTIONAL, 'Force the crawlers to restart the crawling rather than continue where it left', false],
            ['pubYear', null, InputOption::VALUE_OPTIONAL, 'Limit WoS results to this year', null],
            ['pubDateStart', null, InputOption::VALUE_OPTIONAL, 'Limit WoS results from this date', null],
            ['pubDateEnd', null, InputOption::VALUE_OPTIONAL, 'Limit WoS results to this date', null],
            ['wosViewType', null, InputOption::VALUE_OPTIONAL, 'Use SR instead of FR to not count against the yearly quota', null],
        ];
    }

    /**
     * Execute the console command.
     * @return void
     */
    public function handle()
    {
        
        /*
        $bar = $this->output->createProgressBar();
        $bar->start($max); 
        $bar->advance($x);
        $bar->setProgress($x);
        /**/

        $parseData = filter_var($this->option('parseData'), FILTER_VALIDATE_BOOLEAN);
        $importData = filter_var($this->option('importData'), FILTER_VALIDATE_BOOLEAN);
        $fullCrawl = filter_var($this->option('fullCrawl'), FILTER_VALIDATE_BOOLEAN);
        $forceRestart = filter_var($this->option('forceRestart'), FILTER_VALIDATE_BOOLEAN);
        $rows = $this->option('rows');
        $pubYear = intval($this->option('pubYear'));
        $pubDateStart = $this->option('pubDateStart');
        $pubDateEnd = $this->option('pubDateEnd');
        $wosViewType = $this->option('wosViewType');
        $crawlerId = $this->argument('crawlerId');
        
        $crawlerModel = CrawlerModel::find($crawlerId);
        
        if(!empty($crawlerModel)) {
            
            // $this->info("\r\n\r Starting import for crawler ID: " . $crawlerId . "");
            
            $crawlerType = $crawlerModel->type;
            $crawlerSavedParams = array_get($crawlerModel->params, $crawlerType, []);

            // for these crawlers, we need to replace the params saved in db with the cursor version 
            if ($fullCrawl && in_array($crawlerModel->type, ['CrossrefListCrawler', 'CrossrefJournalArticlesByISSNCrawler'])) {
                if(isset($crawlerSavedParams['start'])) {
                    unset($crawlerSavedParams['start']);
                }
                if(!isset($crawlerSavedParams['start'])) {
                    $crawlerSavedParams['cursor'] = '*';
                }
            }


            $lastCrawledParams = $crawlerModel->last_crawled_params;
            
            $config = $fullCrawl && $lastCrawledParams && !$forceRestart ? $lastCrawledParams : ['params' => $crawlerSavedParams];

            // dd($config);
            
            // override the $rows config from the command 
            if($rows > 0) {
                $config['rows'] = $rows;
            }

            $config = array_merge($config, [
                'parseData'         => $parseData,
                'importData'        => $importData,
                'fullCrawl'         => $fullCrawl,
                'crawlerType'       => $crawlerType,
                'crawlerModel'      => $crawlerModel,
                'pubYear'           => $pubYear,
                'pubDateStart'      => $pubDateStart,
                'pubDateEnd'        => $pubDateEnd,
                'wosViewType'       => $wosViewType,
            ]);

            $data = Crawler::deepCrawl($config, $this->output);
            
            // return $this->info("\r\n Finished import for crawler ID: " . $crawlerId . "\r\n");
            
        }
        else {
            return $this->error("\r\n\r\n404 Crawler not found! ID: " . $crawlerId . "\r\n");
        }
        
    }

    
}
