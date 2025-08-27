<?php

namespace Nextico\Crawler\Classes;

use Cache;
use Illuminate\Support\Facades\Config;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;
use Nextico\Crawler\Models\WosItem as WosItemModel;
use October\Rain\Exception\ApplicationException;

class WOSBaseCrawler
{

    public $apiId = 6;
    public $apiConfig;
    public $config;
    public $cacheTime; // 60 minutes cache by default 
    public $cacheStore;
    public $parser;
    public $params = [];
    public $fullCrawl = false;

    /**
     * Store the singleton of the progress bar 
     * @var type 
     */
    static $progressBar;
    static $output;

    /**
     * Implement required WoS authentication here 
     * to be used by all the WoS cralwers 
     */
    public function __construct($config = [])
    {

        $apiConfig = Config::get('nextico.crawler::apis.' . $this->apiId);

        if (empty($apiConfig)) {
            throw new ApplicationException('Wrong API ID');
        }
        $this->apiConfig = $apiConfig;

        if (!isset($config['params']['start']) || intval($config['params']['start']) < 1) {
            $config['params']['start'] = 1;
        } else {
            $config['params']['start'] = intval($config['params']['start']);
        }

        if (!isset($config['params']['rows']) || intval($config['params']['rows']) < 1 || intval($config['params']['rows']) > 100) {
            $config['params']['rows'] = 100;
        } else {
            $config['params']['rows'] = intval($config['params']['rows']);
        }

        if (isset($config['params']) && !is_array(current($config['params']))) {
            $config['params'] = [
                $config['params']
            ];
        }

        $this->config = $config;

        $this->cacheStore = Cache::store(Config::get('nextico.crawler::api_cache_store'));
        $this->cacheTime = Config::get('nextico.crawler::api_cache_time');
    }

    public function deepCrawl($config = [], $output = null, $refreshCache = false)
    {
        $res = [];
        if (empty($config)) {
            $config = $this->config;
        }

        $crawlerModel = array_get($config, 'crawlerModel', null);

        if (!empty($config['params'])) {
            foreach ($config['params'] as $k => $v) {
                $c = $config;
                $c['params'] = $v;
                $res = $this->crawl($c, 0, $output, $refreshCache);
            }
        }

        if ($crawlerModel && array_get($config, 'fullCrawl')) {
            $crawlerModel->update(['last_crawled_at' => date('Y-m-d H:i:s')]);
        }

        return $res;
    }

    public function crawl($config = [], $iteration = 0, $output = null, $refreshCache = false)
    {
        $pubYear = intval(array_get($config, 'pubYear', 0));
        $pubDateStart = array_get($config, 'pubDateStart', null);
        $pubDateEnd = array_get($config, 'pubDateEnd', null);
        $wosViewType = array_get($config, 'wosViewType');

        $startDate = '2020-01-01';
        $endDate = date('Y-m-d');

        if(preg_match('/^\d{4}-\d{2}-\d{2}$/', $pubDateStart)) {
            $startDate = $pubDateStart;
        }
        elseif ($pubYear >= 1900 && $pubYear <= date('Y')) {
            $startDate = $pubYear . '-01-01';
        }

        if(preg_match('/^\d{4}-\d{2}-\d{2}$/', $pubDateEnd)) {
            $endDate = $pubDateEnd;
        }
        elseif ($pubYear >= 1900 && $pubYear <= date('Y')) {
            $endDate = $pubYear . '-12-31';
        } 

        $res = [];
        $recordsFound = 0;

        $parseData = filter_var(array_get($config, 'parseData'), FILTER_VALIDATE_BOOLEAN);
        $importData = filter_var(array_get($config, 'importData'), FILTER_VALIDATE_BOOLEAN);
        $fullCrawl = filter_var(array_get($config, 'fullCrawl'), FILTER_VALIDATE_BOOLEAN);
        $crawlerModel = array_get($config, 'crawlerModel', null);

        $searchParams = [
            'queryParameters' => [
                'databaseId' => 'WOS',
                'lang' => 'en',
                'firstRecord' => $config['params']['start'],
                'count' => $config['params']['rows'],
                'publishTimeSpan' => $startDate . '+' . $endDate,
                'sortField' => 'LD+A',
                'optionView' => 'SR', // summary view, doesn't count against the quota
                // 'optionView' => 'FR', // full record view, counts against the quota
            ],
        ];

        if($fullCrawl) {
            $searchParams['queryParameters']['optionView'] = 'FR'; // get the full record only for fullCrawl calls 
        }

        // override the wos view type if set 
        if($wosViewType) {
            $searchParams['queryParameters']['optionView'] = $wosViewType;
        }

        $userQueryData = [];

        if ($issn = array_get($config['params'], 'issn')) {
            $userQueryData[] = 'IS=' . $issn;
        }
        if ($query = array_get($config['params'], 'query')) {
            $userQueryData[] = $query;
        }

        if (!empty($userQueryData)) {
            $searchParams['queryParameters']['usrQuery'] = '(' . implode(') AND (', $userQueryData) . ')';
        }

        ini_set('max_execution_time', 18000);
        ini_set('memory_limit', '-1');

        self::$output = $output;
        
        $dbParams = $config;
        if (isset($dbParams['crawlerModel'])) {
            unset($dbParams['crawlerModel']);
        }

        if ($crawlerModel) {
            $crawlerId = $crawlerModel->id;
        } else {
            $crawlerId = 0;
        }

        if (empty($config)) {
            $config = $this->config;
        }

        $quotaRemaining = 0;
        $queryId = null;
        $isQueryIdCall = false;


        $cacheKey = md5(json_encode(array_merge($searchParams)));

        $baseUri = $this->apiConfig['baseUrl'];

        // if (isset($config['queryId']) && !empty($config['queryId'])) {
        //     $queryId = $config['queryId'];
        //     $baseUri .= 'query/' . $config['queryId'];
        //     $isQueryIdCall = true;
        // } 

        // dd($config);

        $requestOptions = [
            'base_uri' => $baseUri,
            'timeout' => 120.0,
        ];

        $client = new Client($requestOptions);
        $headers = $this->apiConfig['headers'];

        $params = array_merge($searchParams, $this->config['params']);

        $requestOptions['query'] = $params['queryParameters'];

        $uri = '?' . http_build_query($params['queryParameters']);

        dump('WoS Crawler ID: ' . $crawlerId . ' ' . urldecode("{$baseUri}{$uri}" . "\r\n"));

        $timestampStart = microtime(true);

        Log::info("\r\n" . date('Y-m-d H:i:s') . "\r\n");
        Log::info($this->apiConfig['baseUrl'] . $uri . "\r\n");

        

        try {
            $response = $client->request('GET', $uri, [
                'headers' => $headers,
                //'debug' => true,
            ]);

            $contentType = $response->getHeader('Content-Type');
            $xmlTypesAllowed = [
                'text/xml',
                'application/xml',
                'text/xml;charset=UTF-8',
            ];

            $timestampEndGuzzleCall = microtime(true);

            dump('Guzzle call : ' . round(($timestampEndGuzzleCall - $timestampStart), 4) . "");

            Log::info("Guzzle call : " . round(($timestampEndGuzzleCall - $timestampStart), 4) . "");

            if (isset($contentType[0]) && in_array($contentType[0], $xmlTypesAllowed)) {
                $res = (string) $response->getBody();
            } else {
                $res = json_decode($response->getBody(), true);
            }

            $resHeaders = $response->getHeaders();

            $quotaRemaining = array_get($resHeaders, 'X-REC-AmtPerYear-Remaining.0');

            dump('WoS Quota remaining: ' . $quotaRemaining . "\r\n");
            Log::info("WoS Quota remaining: " . $quotaRemaining . "\r\n");

            $timestampEndResponseDecode = microtime(true);
            Log::info("Guzzle response decode : " . round($timestampEndResponseDecode - $timestampEndGuzzleCall, 4) . "");

            $timestampEndCallLog = microtime(true);
            Log::info("Guzzle call LOG : " . round($timestampEndCallLog - $timestampEndResponseDecode, 4) . "");

            if(!$queryId) {
                $queryId = array_get($res, 'QueryResult.QueryID');
                $recordsFound = array_get($res, 'QueryResult.RecordsFound');

                // $config['queryId'] = $queryId;
                $config['recordsFound'] = $recordsFound;

            } else {
                $recordsFound = array_get($config, 'recordsFound');
            }

            dump('Crawler ID: ' . $crawlerId. ': ' . $recordsFound . ' records found');

            Log::info(['WoS Crawler: ' . $config['crawlerModel']->id, $config['crawlerModel']->title, 'records found: ' . $recordsFound]);


        } catch (\Exception $ex) {
            Log::error($ex->getMessage());
            Log::info("Error: " . $ex->getMessage() . "");
            if (env('APP_ENV') == 'local') {
                dd($ex->getMessage());
            }
            $statusCode = $ex->getCode();
        }

        // dump("{$recordsFound};{$config['crawlerModel']->id};{$config['crawlerModel']->title}"); 

        if ($crawlerModel) {
            $crawlerModel->total_items = $recordsFound;
            $crawlerModel->save();
        }

        $dbParams['cacheKey'] = $cacheKey;
        $dbParams['searchParams'] = $searchParams;
        // $dbParams['queryId'] = $queryId;
        $dbParams['recordsFound'] = $recordsFound;

        if ($fullCrawl && $crawlerModel) {
            $crawlerModel->last_crawled_params = $dbParams;
            $crawlerModel->save();
        }

        // $res = $this->cacheStore->get($cacheKey);

        Log::info([
            'params' => $config['params'],
            // 'queryId' => $queryId,
            'searchParams' => $searchParams,
            'recordsFound' => $recordsFound,
            'cacheKey' => $cacheKey,
            'pubYear' => $pubYear,
            'pubDateStart' => $pubDateStart,
            'pubDateEnd' => $pubDateEnd,
            'wosViewType' => $wosViewType,
        ]);


        // if (empty($res) || $refreshCache) {
        //     $this->cacheStore->put($cacheKey, $res, $this->cacheTime);
        // }

        // if this is a secondary query (not the first one), we need to get the records from the right path
        if ($isQueryIdCall) {
            $resItems = array_get($res, 'Records.records.REC', []);
        } else {
            $resItems = array_get($res, 'Data.Records.records.REC', []);
        }

        $res['items'] = $resItems;  

        if (count($resItems) == 0) {
            if($fullCrawl) {
                dump('no records found');
            }
            return [];
        }

        // parse data 
        if ($parseData || $importData || $fullCrawl) {

            if (!$this->parser) {
                throw new ApplicationException('No parser defined!');
            }

            $parser = new $this->parser();
            $res['recordsFound'] = $recordsFound;
            $res = $parser->parse($res);

            // check if the import or full crawl param is set and import data if so
            if (($importData || $fullCrawl)) {

                // init the progress bar 
                if ($fullCrawl) {
                    $progressBarMaxItems = $res['recordsFound'];
                } else {
                    $progressBarMaxItems = count($res['items']);
                }
                $currentProgress = isset($config['params']['start']) ? $config['params']['start'] : 0;

                self::initProgressBar($crawlerId, $progressBarMaxItems, $currentProgress);

                // import the first set of results 
                if (isset($res['items']) && !empty($res['items'])) {
                    try {
                        foreach ($res['items'] as $itemData) {
                            if(!isset($itemData['raw_json'])) {
                                dd('NO raw_json DATA!!!', $itemData);
                            }
                            if (!empty($itemData)) {
                                $this->saveWosItem($itemData, $crawlerId, $config);
                            }
                            self::advanceProgressBar($crawlerId);
                        }
                    } catch (Exception $ex) {
                        dd($ex->getMessage());
                    }

                    Log::info([
                        'crawlerType' => 'WOS',
                        'currentProgress' => $currentProgress,
                        'recordsFound' => $recordsFound,
                        'quotaRemaining' => $quotaRemaining,
                    ]);


                    // if we want to crawl the whole set of items and there are still items to crawl
                    if ($currentProgress <= $recordsFound && $fullCrawl) {

                        // need to add a pause here, because we have throttling restriction on the API and can get banned 
                        sleep(1);

                        $config['params']['start'] = $currentProgress + count($res['items']);
                        // $config['queryId'] = $queryId;
                        $config['recordsFound'] = $recordsFound;

                        // free some memory
                        // unset($res);
                        $res = null;

                        $res = $this->crawl($config, $iteration, $output, $refreshCache);
                    }
                }
            }
        }

        // ini_set('max_execution_time', 60);
        // ini_set('memory_limit', '256M');

        $iteration++;

        array_unshift($res, ['quotaRemaining' => array_get($quotaRemaining, 0)]);
        return $res;
    }

    /**
     * Fill an instance of the WosItemModel with the itemData and create or update it
     */
    public function saveWosItem($itemData, $crawlerId = 0, $config = [])
    {
        $itemData['crawler_id'] = $crawlerId;

        $wosItemData['title'] = $itemData['title'];
        $wosItemData['doi'] = array_get($itemData, 'doi', array_get($itemData, 'xref_doi'));
        $wosItemData['type'] = $itemData['type'];
        $wosItemData['original_type'] = $itemData['original_type'];
        $wosItemData['raw_json'] = $itemData['raw_json'];
        $wosItemData['parent_title'] = $itemData['parent_title'];
        $wosItemData['publisher_name'] = $itemData['publisher_name'];
        unset($itemData['original_type']);

        $wosItemData['meta_data'] = $itemData;

        $crawlerIds = [];

        $wosItem = WosItemModel::firstOrNew(['wos_id' => $itemData['wos_id']]);

        $wosItem->fill($wosItemData);

        if (empty($wosItem->title)) {
            dd('NO TITLE', $wosItem->toArray());
        }

        // if the item already exists, just update the raw_json field
        if ($wosItem->id) {
            Log::info([
                'msg' => 'wos item existing',
                'id' => $wosItem->id,
            ]);
        }

        
        // insert new or update existing item
        $wosItem->save();

        // if the item already exists, we need to keep the crawler_ids array
        if (!empty($wosItem->id)) {
            $crawlerIds = $wosItem->crawler_ids;
        }
        if ($crawlerId > 0) {
            $crawlerIds[] = $crawlerId;
        }
        $crawlerIds = array_unique($crawlerIds);
        $wosItem->crawler_ids = $crawlerIds;
        $wosItem->save();

        Log::info([
            'msg' => 'wos item saved',
            'id' => $wosItem->id,
        ]);

        /*
        if(!empty($itemData['type'])) {
            $itemSaver = new BaseItemSaver();

            // source_type=0 means crawler 
            // source_type=1 means manual submission 
            $itemData['source_type'] = 0;

            // if we want to force all items from this crawler to layer_1 
            if(array_get($config['params'], 'force_layer_1') == 1) {
                // we need to set manual_submission=1 as well, otherwise the ElasticSearch query will override this 
                $itemData['manual_submission'] = 1; 
                $itemData['layer_1'] = 1; 

            }

            $itemSaver->saveItem($itemData);
            
        }
        /** */
    }

    /**
     * Static method to initialize the progress bar 
     * 
     * @param int $max the max value for the progress bars 
     * @param int $currentProgress the current progress value 
     */
    public static function initProgressBar($crawlerId = 0, $max = 0, $currentProgress = null)
    {
        if (self::$output) {
            if (!isset(self::$progressBar[$crawlerId])) {
                self::$progressBar[$crawlerId] = self::$output->createProgressBar($max);
            }

            if ($currentProgress) {
                self::$progressBar[$crawlerId]->setProgress($currentProgress);
            }
        }
    }

    /**
     * Static method to trigger progress bar advance 
     * 
     * @param int $step the number of steps to advance the bar with 
     */
    public static function advanceProgressBar($crawlerId = 0, $step = 1)
    {
        if (isset(self::$progressBar[$crawlerId])) {
            self::$progressBar[$crawlerId]->advance($step);
        }
    }

    public function logInfo($info)
    {
        if ($this->fullCrawl == true) {
            print $info . " \r\n";
        }
    }
}
