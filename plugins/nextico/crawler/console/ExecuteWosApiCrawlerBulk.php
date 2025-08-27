<?php

namespace Nextico\Crawler\Console;

use Illuminate\Console\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;

class ExecuteWosApiCrawlerBulk extends Command
{
    /**
     * @var string The console command name.
     */
    protected $name = 'execute-wos-api-crawler-bulk';

    /**
     * @var string The console command description.
     */
    protected $description = 'Run all the WoS crawlers defined in backend > crawler > crawlers. ';

    /**
     * Get the console command arguments.
     * @return array
     */
    protected function getArguments()
    {
        return [
            ['crawlers', InputArgument::OPTIONAL, 'IDs of the crawlers to run, separated by comma. Leave empty to crawl all.'],
        ];
    }

    /**
     * Get the console command options.
     * @return array
     */
    protected function getOptions()
    {
        return [
            ['parseData', null, InputOption::VALUE_OPTIONAL, 'Weather to parse the result to items or return the full API response', 1],
            ['importData', null, InputOption::VALUE_OPTIONAL, 'Weather to import the data for the current page', 1],
            ['fullCrawl', null, InputOption::VALUE_OPTIONAL, 'Weather do the full crawl and import the data for all pages', 1],
            ['rows', null, InputOption::VALUE_OPTIONAL, 'Change the number of rows configured in crawler that are requested from the API', null],
            ['forceRestart', null, InputOption::VALUE_OPTIONAL, 'Force the crawlers to restart the crawling rather than continue where it left', 0],
            ['fromCrawlerId', null, InputOption::VALUE_OPTIONAL, 'Select crawlers >= than the specified crawler ID', null],
            ['toCrawlerId', null, InputOption::VALUE_OPTIONAL, 'Select crawlers <= than the specified crawler ID', null],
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
        $options = $this->option();
        $options['crawlerTypes'] = 'WOSJournalArticlesByISSNCrawler,WOSJournalArticlesByQueryCrawler';

        foreach ($options as $k => $v) {
            $optionsPrepared['--' . $k] = $v;
        }

        $optionsPrepared['crawlers'] = $this->argument('crawlers');
        
        $this->call('execute-api-crawler-bulk', $optionsPrepared);

        
        // $this->info("Running post processing of WoS items");

        // $this->call('wos-import-items-bulk', [
        //     '--fromUpdatedAt' => date('2020-01-01 00:00:00'),
        // ]);

        // $this->call('update-items-taxonomies', [
        //     '--sourceType' => 6, 
        //     '--fromUpdatedAt' => date('2020-01-01 00:00:00'),
        // ]);
        /** */
    }
}
