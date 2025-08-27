<?php namespace Nextico\Scraper\Classes;

use October\Rain\Exception\ApplicationException;
use Config;
use Log;
use Nextico\Crawler\Classes\Common\Crawler;
use Nextico\Crawler\Classes\DiffBotArticleParser;
use Nextico\Crawler\Models\ItemIndexData as ItemIndexDataModel;
use Nextico\Crawler\Classes\ScopusItemParser;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Promise;
use GuzzleHttp\Cookie\CookieJar;
use Psr\Http\Message\ResponseInterface;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\TransferStats;

/**
 * Collection of methods for scraping content 
 */
class ScopusScraper 
{

    public function __construct() {
        
    }
    
    public function scrapeItemsIndexData($totalLimit = null, $throttle = 5, $bar = null) 
    {
        
        ini_set('memory_limit', '512M');
        
        $baseQuery = ItemIndexDataModel::whereNull('parsed_at')
                ->whereNotNull('doi_api_item_original_url')
                ->where('doi_api_item_original_url', '<>', '')
                ->where('doi_api_item_original_url_domain', 'linkinghub.elsevier.com');
        
        $total = $baseQuery->count();
        $process = true;
        $count = 0;
        $return = '';
        $totalPerQuery = min($totalLimit, 100);
        $chunkSize = $throttle <= 0 ? 5 : $throttle;
        $scopusConfig = Config::get('nextico.crawler::apis.1');
        
        $bar->start($totalLimit ? min($total, $totalLimit) : $total);
        
        while($process) {
            
            $items = $baseQuery->limit($totalPerQuery)->get();

            if(count($items)) {
                $items->chunk($chunkSize)->each(function($items) use(&$count, $totalLimit, &$bar, $scopusConfig, &$process) {
            
                    $urls = $items->pluck('doi_api_item_original_url');

                    $scopusApiUrls = [];

                    foreach($urls as $k => $url) {
                        $scopusApiUrl = str_replace(['https://linkinghub.elsevier.com/retrieve/pii/', 'http://linkinghub.elsevier.com/retrieve/pii/'], $scopusConfig['baseUrl'] . 'article/pii/', $url) . '?httpAccept=application/json';
                        $scopusApiUrls[$url] = $scopusApiUrl;
                    }

                    $data = $this->scrapeUrls($scopusApiUrls);

                    if(!empty($data)) {

                        foreach($urls as $url) {

                            if(isset($data['raw']['bodies'][$url])) {

                                $rawUrlData = $data['raw']['bodies'][$url];
                                $processedUrlData = $data['processed'][$url];

                                $insertData = [
                                    'item_original_url' => $url,
                                    'extracted_data' => $rawUrlData,
                                    'extracted_abstract' => $processedUrlData['abstract'],
                                    'parsed_at' => date('Y-m-d H:i:s'),
                                ];

                                $itemModel = ItemIndexDataModel::where('doi_api_item_original_url', $url)->first();

                                if(!empty($itemModel)) {
                                    $itemModel->fill($insertData);
                                    $itemModel->save();
                                }
                                else {
                                    Log::error('ItemModel not found for ' . $url, $insertData);
                                }

                                $bar->advance();
                                $count++;
                            }
                            else {
                                Log::error('Scopus Crawler error! Requested URL: ' . $url);
                            }
                        }
                    }

                    
                    if($totalLimit && $count >= $totalLimit) {
                        // break the while loop 
                        $process = false;
                        
                        // stop the closure function
                        return false;
                    }
                });
            }
            else {
                break;
            }
        }

        return 'Scopus parsed ' . $count . ' URLs'; 
        
    }


    public function scrapeUrls($urls) 
    { 

        $scopusConfig = Config::get('nextico.crawler::apis.1');
        
        $crawlUrls = [];
        $results = [];
        
        if(empty($urls)) {
            throw new ApplicationException('You need to specify an array of urls');
        }
        
        foreach($urls as $k => $url) {
            $crawlUrls[$k] = $url;
        }
        
        $data['raw'] = Crawler::crawlUrls($crawlUrls, false, true, $scopusConfig['headers']);  
        
        if(isset($data['raw']['bodies']) && !empty($data['raw']['bodies'])) {
            foreach($data['raw']['bodies'] as $k => $body) {
                $data['processed'][$k]['abstract'] = $body['full-text-retrieval-response']['coredata']['dc:description'];
            }
        }
        
        return $data;
        
    }

    
}