<?php

namespace Nextico\Crawler\Classes;

use Cache;
use Config;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Log;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log as FacadesLog;
use Nextico\Crawler\Classes\BaseItemSaver;
use Nextico\Crawler\Classes\QueueCrawler;
use October\Rain\Exception\ApplicationException;
use Illuminate\Validation\ValidationException;

class BaseCrawler
{

    public $apiConfig;
    public $config;
    public $uri;
    public $cacheTime; // 60 minutes cache by default
    public $cacheStore;
    public $parser;
    public $fullCrawl = false;

    /**
     * Store the singleton of the progress bar
     * @var type
     */
    static $progressBar;
    static $output;

    public $params = [];

    /*
     * Array of pagination params
     * The keys are the param names, the values are numbers for numeric iterations, representing the value to add for the next page
     * or arrays of values for list iterations (eg. list of years, publisher IDs etc.)
     */
    public $paginationParams = [];

    public function __construct($apiId, $config = [])
    {

        $apiConfig = Config::get('nextico.crawler::apis.' . $apiId);

        if (empty($apiConfig)) {
            throw new ApplicationException('Wrong API ID');
        }
        $this->apiConfig = $apiConfig;

        // if (isset($config['params']) && !is_array(current($config['params']))) {
        //     $config['params'] = [
        //         $config['params']
        //     ];
        // }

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

            if(isset($config['params']['params'])) {
                $config['params'] = $config['params']['params'];
            }

            $res = $this->crawl($config, 0, $output, $refreshCache);
            
            // foreach ($config['params'] as $k => $v) {
            //     $c = $config;
            //     $c['params'] = $v;

            //     dd($c); 
            //     $res = $this->crawl($c, 0, $output, $refreshCache);
            // }
        }

        if ($crawlerModel && array_get($config, 'fullCrawl')) {
            $crawlerModel->update(['last_crawled_at' => date('Y-m-d H:i:s')]);
        }

        return $res;
    }


    public function crawl($config = [], $iteration = 0, $output = null, $refreshCache = false, $try = 1)
    {
        // store the params exactly as they were supplied on method call, so we can re-call the method for a number of Tries, if the api call fails 
        $initialConfig = $config;
        $initialIteration = $iteration;
        $initiaOutput = $output;
        $initialRefreshCache = $refreshCache;
        $initialTry = $try;

        ini_set('max_execution_time', 3600);
        ini_set('memory_limit', '1G');

        $parseData = array_get($config, 'parseData', false);
        $importData = array_get($config, 'importData', false);
        $fullCrawl = $this->fullCrawl = array_get($config, 'fullCrawl', false);
        $crawlerModel = array_get($config, 'crawlerModel', null);

        $uri = array_get($config, 'uri', $this->uri);

        self::$output = $output;

        if ($crawlerModel) {
            $crawlerId = $crawlerModel->id;
        } else {
            $crawlerId = 0;
        }

        if (empty($uri)) {
            throw new ValidationException(['uri' => 'You must provide an uri to crawl']);
        }
        
        if (empty($config)) {
            $config = $this->config;
        }

        if (!empty($config['params']) && is_array($config['params'])) {

            // add a custom replacement for crossref [[from_index_date]] filter with the last_crawled_at timestamp from the crawler model 
            $lastCrawledAtFilter = '';
            
            if ($crawlerModel && $crawlerModel->last_crawled_at && in_array($crawlerModel->type, ['CrossrefListCrawler', 'CrossrefJournalArticlesByISSNCrawler'])) {
                // $lastCrawledAtFilter = '&filter=from-created-date:' . substr($crawlerModel->last_crawled_at, 0, 10);
            }
            
            $config['params']['from_index_date'] = $lastCrawledAtFilter;
            // $config['params']['from_index_date'] = '&filter=from-created-date:2023-10-01';
            foreach ($config['params'] as $k => $v) {
                if (!empty($k)) {
                    $uri = str_replace('[[' . $k . ']]', $v, $uri);
                }
            }
            
        } else {
            return [];
        }

        // dd($this->apiConfig['baseUrl'] . $uri);

        $cacheKey = md5($uri);

        // $this->logInfo("Caching uri: " . $uri);
        // $this->logInfo("Caching key: " . $cacheKey);

        $dbParams = $config;
        if (isset($dbParams['crawlerModel'])) {
            unset($dbParams['crawlerModel']);
        }
        $dbParams['uri'] = $uri;
        $dbParams['fullUri'] = $this->apiConfig['baseUrl'] . $uri;
        $dbParams['cacheKey'] = $cacheKey;

        // dd($this->apiConfig['baseUrl'] . $uri); 

        // $res = $this->cacheStore->get($cacheKey);
        $res = [];

        
        Log::info([
            'url' => $this->apiConfig['baseUrl'] . $uri,
            'cacheKey' => $cacheKey
        ]);

        // disable the cache; crossrefh cursor pagination uses the same cursor => uri for each page, so the cache key is the same for each page
        // which prevents us from getting the next page of results
        if (true || empty($res) || $refreshCache) {

            $requestOptions = [
                'base_uri' => $this->apiConfig['baseUrl'],
                'timeout'  => 120.0,
            ];

            $client = new Client($requestOptions);
            $headers = $this->apiConfig['headers'];

            $timestampStart = microtime(true);

            $this->logInfo("\r\n" . date('Y-m-d H:i:s') . "\r\n");
            $this->logInfo($this->apiConfig['baseUrl'] . $uri . "\r\n");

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
                    'text/xml; charset=UTF-8',
                ];

                $timestampEndGuzzleCall = microtime(true);

                $this->logInfo("Guzzle call : " . round(($timestampEndGuzzleCall - $timestampStart), 4) . "");

                if (isset($contentType[0]) && in_array($contentType[0], $xmlTypesAllowed)) {
                    $res = (string) $response->getBody();
                } else {
                    $res = json_decode($response->getBody(), true);
                }

                $timestampEndResponseDecode = microtime(true);
                $this->logInfo("Guzzle response decode : " . round(($timestampEndResponseDecode - $timestampEndGuzzleCall), 4) . "");

                Log::info([
                    'operation' => 'items crawler run',
                    'crawler_id' => $crawlerId,
                    'params' => $dbParams,
                ]);

                $timestampEndCallLog = microtime(true);
                $this->logInfo("Guzzle call LOG : " . round(($timestampEndCallLog - $timestampEndResponseDecode), 4) . "");

                if ($fullCrawl && $crawlerModel) {
                    print_r($dbParams); 
                    $crawlerModel->last_crawled_params = $dbParams;
                    $crawlerModel->save();
                }
            } catch (\Exception $ex) {
                Log::error($ex->getMessage());
                $this->logInfo("Error: " . $ex->getMessage() . "");

                $statusCode = $ex->getCode();

                if ($statusCode != 404 && $try < 3) {
                    $try++;

                    $this->logInfo("Waiting for 30s ");
                    sleep(30);

                    $this->logInfo("Retry #' . $try . ' to call the API: ");
                    return $this->crawl($initialConfig, $initialIteration, $initiaOutput, $initialRefreshCache, $try);
                }
            }

            // disable the cache; crossrefh cursor pagination uses the same cursor => uri for each page, so the cache key is the same for each page
            // which prevents us from getting the next page of results
            // $this->cacheStore->put($cacheKey, $res, $this->cacheTime);
        }

        // required by an error in Ethming xml file which sometimes repeats this line
        // inside the xml file, breaking the parsing
        $res = str_replace('<?xml version="1.0"?>', '', $res);

        // parse data
        if (!empty($res) && ($parseData || $importData || $fullCrawl)) {

            if (!$this->parser) {
                throw new ApplicationException('No parser defined!');
            }
            // dd($this->parser, substr($res, 0, 1000)); 
            
            $parser = new $this->parser();
            $res = $parser->parse($res);

            // check if the import or full crawl param is set and import data if so
            if (($importData || $fullCrawl)) {
                
                // init the progress bar
                if ($fullCrawl) {
                    $progressBarMaxItems = $res['total_items'];
                } else {
                    $progressBarMaxItems = count($res['items']);
                }
                $currentProgress = isset($config['params']['start']) ? $config['params']['start'] : 0;

                self::initProgressBar($crawlerId, $progressBarMaxItems, $currentProgress);

                // $this->logInfo( "\n\ncount($res['items']) = " . count($res['items']) . "\n\n" );

                // import the first set of results
                if (isset($res['items']) && !empty($res['items'])) {

                    $this->logInfo("Processing " . count($res['items']) . " rows for crawler " . $crawlerId);
                    
                    try {

                        $resOffset = $currentProgress;
                        $resRows = array_get($config['params'], 'rows');
                        $resTotal = array_get($res, 'total_items');

                        $this->logInfo(json_encode($config['params'], JSON_PRETTY_PRINT));
                        $this->logInfo("Processing " . $resTotal . " results for crawler " . $crawlerId);

                        $itemSaver = new BaseItemSaver();
                        $itemIndex = $resOffset + 1;

                        foreach ($res['items'] as $itemData) {

                            $timestampStart = microtime(true);

                            if (!empty($itemData)) {
                                if (isset($crawlerModel)) {
                                    $itemData['crawler_id'] = $crawlerModel->id;
                                    // source_type=0 means crawler
                                    // source_type=1 means manual submission
                                    $itemData['source_type'] = 0;
                                }

                                // if we want to force all items from this crawler to layer_1
                                if (array_get($config['params'], 'force_layer_1') == 1) {
                                    // we need to set manual_submission=1 as well, otherwise the ElasticSearch query will override this
                                    $itemData['manual_submission'] = 1;
                                    $itemData['layer_1'] = 1;
                                }
                                
                                $item = $itemSaver->saveItem($itemData, 'crawler_' . $crawlerId);
                                
                                $itemId = (!empty($item) ? $item->id : null);
                                $doi = (!empty($item) && $item->doi ? $item->doi : null);

                                $timestampEnd = microtime(true);

                                self::advanceProgressBar($crawlerId);
                                print str_pad($itemIndex, 5, " ", STR_PAD_LEFT) . ' Item ' . $itemId . '// DOI ' . $doi . ' : ' . round(($timestampEnd - $timestampStart), 4) . " \r\n";
                                $itemIndex++;
                            } else {
                                self::advanceProgressBar($crawlerId);
                            }
                        }
                    } catch (\Exception $ex) {
                        dd($ex->getMessage());
                    }

                    // if we want to crawl the whole
                    if (!empty($res['items']) && $fullCrawl && !empty($this->paginationParams)) {

                        /*
                        Queue::push('\Nextico\Crawler\Classes\QueueCrawler@queueFullImport', [
                            'uri' => array_get($config, 'uri', $this->uri),
                            'config' => $config,
                            'paginationParams' => $this->paginationParams
                        ]);
                        /**/

                        foreach ($this->paginationParams as $k => $v) {

                            // give it a 5s rest after each iteration, so the Elasticsearch engine and Mysql db can catch up 
                            $this->logInfo("Resting for 5 seconds between iterations ");
                            sleep(5);

                            if (isset($config['params'][$k])) {
                                if (is_callable([$this, 'processPagination'])) {
                                    $config = $this->processPagination($config, $k);
                                    $res = $this->crawl($config, $iteration, $output);
                                } elseif ($k == 'cursor' && array_get($res, 'next_cursor')) {
                                    $config['params'][$k] = urlencode(array_get($res, 'next_cursor'));
                                    $res = $this->crawl($config, $iteration, $output);
                                } elseif (is_numeric($v)) {
                                    $config['params'][$k] += $v;
                                    $res = $this->crawl($config, $iteration, $output);
                                }
                            }
                        }
                    }
                } else {
                    $this->logInfo("No more items found for crawler " . $crawlerId);
                }
            }
        }

        ini_set('max_execution_time', 60);
        // ini_set('memory_limit', '256M');

        $iteration++;

        return $res;
    }

    public function logInfo($info)
    {
        if ($this->fullCrawl == true) {
            print $info . " \r\n";
        }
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

    /**
     * Iterate a multi-level array of data and generate a matrix of that data
     * @param array $data
     * @return array
     */
    public function iterateArrayToMatrix($data, $matrix = [], $level = 0)
    {

        $k = key($data);
        $currentElement = array_shift($data);
        if (is_string($currentElement)) {
            $currentElement = [
                $currentElement
            ];
        }

        $firstLoop = empty($matrix) ? true : false;

        if (empty($matrix)) {
            foreach ($currentElement as $v) {
                $matrix['key_' . $level][] = [
                    $k => $v
                ];
            }
        } else {

            $matrixKey = key($matrix);
            $matrixElements = array_shift($matrix);
            foreach ($currentElement as $v) {

                foreach ($matrixElements as $vv) {
                    $vv[$k] = $v;
                    $matrix[$matrixKey . '_' . $level][] = $vv;
                }
            }
        }


        if (!empty($data)) {
            $matrix = $this->iterateArrayToMatrix($data, $matrix, $level + 1);
        }

        return $matrix;
    }
}
