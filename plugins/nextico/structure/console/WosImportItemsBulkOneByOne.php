<?php

namespace Nextico\Structure\Console;

use Illuminate\Support\Facades\DB;
use Config;
use Illuminate\Console\Command;
use Nextico\Crawler\Classes\BaseItemSaver;
use Nextico\Crawler\Classes\WOSItemParserGeneric;
use Nextico\Structure\Models\Journal as JournalModel;
use Nextico\Structure\Models\Entity as EntityModel;
use Nextico\Structure\Classes\Import as ImportClass;
use Symfony\Component\Console\Input\InputOption;

class WosImportItemsBulkOneByOne extends Command
{

    /**
     * Parse WoS buffer table and update the doctypes  
     * run it like this: php artisan eurlib-import-items-bulk
     * or: php artisan eurlib-import-items-bulk -l 500 to limit the process to 500 items 
     * data is imported in nextico_structure_items 
     * 
     * @var string The console command name.
     */
    protected $name = 'wos-import-items-bulk';

    /**
     * @var string The console command description.
     */
    protected $description = 'Parse and update EUR Lib items doctype';

    public $wosItemParser;
    public $wosItemParserXml;

    /**
     * Get the console command options.
     * @return array
     */
    protected function getOptions()
    {
        return [
            ['skip', '-s', InputOption::VALUE_OPTIONAL, 'Skip this number of items. Default: 0', 0],
            ['limit', '-l', InputOption::VALUE_OPTIONAL, 'Limit the number of import to sync. Default: All', null],
            ['chunkSize', '-c', InputOption::VALUE_OPTIONAL, 'Select the chunksize of the operations. Default: 100', 100],
            ['fromUpdatedAt', '-f', InputOption::VALUE_OPTIONAL, 'Select the min updated_at date to process. Format "yyyy-mm-dd HH:ii:ss". Default: null', null],
        ];
    }

    /**
     * Execute the console command.
     * @return void
     */
    public function handle()
    {
        $skip = $this->option('skip');
        $limit = $this->option('limit');
        $chunkSize = $this->option('chunkSize');
        $fromUpdatedAt = $this->option('fromUpdatedAt');

        $this->wosItemParser = new WOSItemParserGeneric();

        $this->insertBulkItems($chunkSize, $limit, $skip, $fromUpdatedAt);

        // $this->call('sync-items-from-db', ['--sourceType' => 6, '--fromUpdatedAt' => $fromUpdatedAt]);
    }

    public function insertBulkItems($chunkSize = 100, $limit = null, $skip = 0, $fromUpdatedAt = null)
    {
        $count = 0;

        $crawlers = $this->getWosCrawlers();

        $this->info(" Started bulk importing WOS items ");

        //DB::enableQueryLog();

        $baseQuery = DB::table('nextico_crawler_wos_items AS nsei')
            ->select('nsei.wos_id', 'nsei.raw_json', 'nsei.raw_xml', 'nsei.original_type', 'nsei.type', 'nsei.crawler_ids')
            ->whereIn('nsei.type', [2])
            ->orderBy('nsei.id');

        if ($fromUpdatedAt) {
            $baseQuery = $baseQuery->where('nsei.updated_at', '>=', $fromUpdatedAt);
        }

        $total = $baseQuery->count() - $skip;

        if ($skip) {
            $baseQuery = $baseQuery->skip($skip)->take($total);
        }

        if ($limit > 0) {
            $total = min($limit, $total);
        }

        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");
        $bar->start($total);

        // dd(DB::getQueryLog());

        for ($round = 0; $round < ceil($total / $chunkSize); $round++) {
            $query = (clone $baseQuery)->limit($chunkSize)
                ->skip($skip + $round * $chunkSize);

            $items = $query->get();

            if (empty($items)) {
                break;
            }

            foreach ($items as $item) {
                $wosItemData = $this->parseItem($item);

                if(!$wosItemData) {
                    dump('Could not parse WoS item: ' . $item->wos_id);
                    traceLog('Could not parse WoS item: ' . $item->wos_id);
                    continue;
                }

                // skip items that ar not of these types; 
                // it's faster to select them and then skip, than to filter them from the mysql select 
                if (!in_array($wosItemData['type'], [2])) {
                    continue;
                }
                
                // get the last crawler id
                $crawlerId = null;
                if (!empty($item->crawler_ids)) {
                    $crawlerIds = json_decode($item->crawler_ids, true);

                    // find if any of the crawlers that fetched this item is set to force layer 1
                    $crawlersForceLayer1Count = collect(array_intersect_key($crawlers, array_flip($crawlerIds)))->filter(function ($forceLayer1) {
                        return $forceLayer1;
                    })->count();

                    if($crawlersForceLayer1Count > 0) {
                        $wosItemData['manual_submission'] = 1;
                        $wosItemData['layer_1'] = 1;
                    } else {
                        $wosItemData['manual_submission'] = 0;
                        $wosItemData['layer_1'] = 0;
                    }

                    $crawlerId = array_pop($crawlerIds);
                }

                // array of corresponding item data to match the placeholders  
                $itemData = $wosItemData;

                $itemData['crawler_id'] = $crawlerId;
                $itemData['source_type'] = 6;
                $itemData['created_at'] = $itemData['updated_at'] = date('Y-m-d H:i:s');

                $itemSaver = new BaseItemSaver();
                $item = $itemSaver->saveItem($itemData, 'wos_crawler_' . $crawlerId);

                $bar->advance();
                $count++;
            }
        }

        $bar->finish();

        return $this->info(" Finished bulk importing WOS items. Imported $count items! ");
    }

    public function getWosCrawlers() 
    {
        $crawlers = DB::table('nextico_crawler_crawlers')
            ->select('id', 'params', 'type')
            ->whereIn('type', ['WOSJournalArticlesByISSNCrawler', 'WOSJournalArticlesByQueryCrawler'])
            ->get()
            ->keyBy('id');


        $crawlers = $crawlers->map(function ($crawler) {
            $params = json_decode($crawler->params, true);
            $type = $crawler->type;
            $forceLayer1 = array_get($params, $type . '.force_layer_1', 0);
            return $forceLayer1;
        });

        return $crawlers->toArray();
    }

    /**
     * Proxy method to call the parseItem method from the WosItemParser
     * @param mixed $item
     * @return array
     */
    public function parseItem($item) 
    {
        return $this->wosItemParser->parseItem($item);
    }
}
