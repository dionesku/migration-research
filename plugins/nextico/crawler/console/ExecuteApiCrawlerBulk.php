<?php

namespace Nextico\Crawler\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Nextico\Crawler\Models\Crawler as CrawlerModel;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;
use Illuminate\Support\Facades\Storage;

class ExecuteApiCrawlerBulk extends Command
{
    /**
     * @var string The console command name.
     */
    protected $name = 'execute-api-crawler-bulk';

    /**
     * @var string The console command description.
     */
    protected $description = 'Run all the crawlers defined in backend > crawler > crawlers. You can pass some comma-separated crawler IDs to run the import ony for them.';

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
            ['parseData', null, InputOption::VALUE_OPTIONAL, 'Weather to parse the result to items or return the full API response', true],
            ['importData', null, InputOption::VALUE_OPTIONAL, 'Weather to import the data for the current page', true],
            ['fullCrawl', null, InputOption::VALUE_OPTIONAL, 'Weather do the full crawl and import the data for all pages', true],
            ['rows', null, InputOption::VALUE_OPTIONAL, 'Change the number of rows configured in crawler that are requested from the API', null],
            ['forceRestart', null, InputOption::VALUE_OPTIONAL, 'Force the crawlers to restart the crawling rather than continue where it left', false],
            ['fromCrawlerId', null, InputOption::VALUE_OPTIONAL, 'Select crawlers >= than the specified crawler ID', null],
            ['toCrawlerId', null, InputOption::VALUE_OPTIONAL, 'Select crawlers <= than the specified crawler ID', null],
            ['crawlerTypes', null, InputOption::VALUE_OPTIONAL, 'Select the types of crawlers to run, separated by comma. Default: All that have cron_active = 1', null],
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

        ini_set('memory_limit', -1);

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

        $crawlers = $this->argument('crawlers');

        if (!empty($crawlers)) {
            $crawlers = explode(',', str_replace(' ', '', $crawlers));
        }

        if (empty($crawlers)) {

            $fromCrawlerId = $this->option('fromCrawlerId');
            $toCrawlerId = $this->option('toCrawlerId');
            $crawlerTypes = $this->option('crawlerTypes', null);

            // default to CrossrefJournalArticlesByISSNCrawler
            if (empty($crawlerTypes)) {
                $crawlerTypes = 'CrossrefJournalArticlesByISSNCrawler';
            }

            $query = CrawlerModel::where('cron_active', 1)
                ->whereIn('type', explode(',', $crawlerTypes))
                //->orderBy('rank', 'DESC')
                ->orderBy('id', 'ASC');

            if ($fromCrawlerId) {
                $query->where('id', '>=', $fromCrawlerId);
            }
            if ($toCrawlerId) {
                $query->where('id', '<=', $toCrawlerId);
            }

            $crawlers = $query->get()
                ->pluck('id');
        }

        if (empty($crawlers)) {
            return $this->error("You need to specify some crawlers or enable some in the backend!");
        }

        $storage = Storage::disk('logs');

        try {
            foreach ($crawlers as $crawlerId) {

                if ($this->option('forceRestart')) {
                    CrawlerModel::where('id', $crawlerId)->update([
                        'last_crawled_params' => null
                    ]);
                }
                
                $startTimestamp = date('Y-m-d H:i:s');

                // empty the main log file and start clean for the current crawler 
                file_put_contents(base_path('storage/logs/crawlers.log'), "");
    
                $this->call('execute-api-crawler', [
                    'crawlerId' => $crawlerId,
                    '--parseData'    => $parseData,
                    '--importData'   => $importData,
                    '--fullCrawl'    => $fullCrawl,
                    '--rows'         => $rows,
                    '--forceRestart' => $forceRestart,
                    '--pubYear'      => $pubYear,
                    '--pubDateStart' => $pubDateStart,
                    '--pubDateEnd'   => $pubDateEnd,
                    '--wosViewType'  => $wosViewType,
                ]);
    
                // after the cron finishes, copy the current log to it's own file 
                if ($storage->exists('crawlers.log')) {
                    // store a timestamped version 
                    $storage->copy('crawlers.log', 'crawlers-' . $crawlerId . '-' . date('Y-m-d_H:i:s') . '.log');
    
                    if ($storage->exists('crawlers-' . $crawlerId . '.log')) {
                        $storage->delete('crawlers-' . $crawlerId . '.log');
                    }
                    // store the latest version
                    $storage->copy('crawlers.log', 'crawlers-' . $crawlerId . '.log');
                }
    
                $endTimestamp = date('Y-m-d H:i:s');

                // give it a 5s rest between crawler runs to allow the DBs to catch up 
                // print "Resting for 2 seconds between crawlers \r\n";
                sleep(5);
            }
        } catch (\Throwable $th) {
            trace_log('Error with the API Crawler Bulk run!');
            trace_log($th);

            dump($th->getMessage());

            $endTimestamp = date('Y-m-d H:i:s');

            // Mail::raw(
            //     ['html' => 'CM Bulk Crawler Error! Last crawler: ' . $crawlerId . '<br>' . $startTimestamp . ' - ' . $endTimestamp . '<br>Error: ' . $th->getMessage()],
            //     function ($message) use ($crawlerId) {
            //         $message->from('noreply@crossmigration.eu', 'CrossMigration CRON');
            //         $message->sender('noreply@crossmigration.eu', 'CrossMigration CRON');
            //         $message->to('dragos.ionescu@nextico.ro', 'Dragos Ionescu');
            //         $message->subject('CM Bulk Crawler Error!');
            //     }
            // );
        }

        

        // $this->info("\r\nFinished bulk import\r\n");
    }
}
