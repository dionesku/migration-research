<?php namespace Nextico\Scraper\Classes;

use October\Rain\Exception\ApplicationException;
use Config;
use Log;
use Nextico\Crawler\Classes\Common\Crawler;
use Nextico\Crawler\Classes\DiffBotArticleParser;
use Nextico\Crawler\Models\ItemIndexData as ItemIndexDataModel;

/**
 * Collection of methods for scraping content 
 */
class DiffBotScraper 
{

    public function __construct() {
        
    }
    
    public function scrapeItemsIndexData($urlDomain = null, $totalLimit = null, $throttle = 5, $bar = null) 
    {
        $baseQuery = ItemIndexDataModel::whereNull('parsed_at')
                ->whereNotNull('doi_api_item_original_url')
                ->where('doi_api_item_original_url', '<>', '');
        
        if($urlDomain) {
            $baseQuery->where('doi_api_item_original_url_domain', $urlDomain);
        }
        
        $total = $baseQuery->count();
        $process = true;
        $count = 0;
        $return = '';
        $totalPerQuery = min($totalLimit, 100);
        $chunkSize = $throttle <= 0 ? 5 : $throttle;
        
        $bar->start($totalLimit ? min($total, $totalLimit) : $total);
        
        while($process) {
            
            $items = $baseQuery->limit($totalPerQuery)->get();

            if(count($items)) {
                
                $items->chunk($chunkSize)->each(function($items) use(&$count, $totalLimit, &$bar, &$process) {
            
                    $urls = $items->pluck('doi_api_item_original_url');

                    //dd($urls); 

                    $data = self::scrapeUrls($urls);

                    if(!empty($data)) {

                        foreach($urls as $k => $url) {

                            if(isset($data['raw']['bodies'][$k]['request']['pageUrl'])) {

                                if(!isset($data['raw']['bodies'][$k]['request']['resolvedPageUrl'])) {
                                    $data['raw']['bodies'][$k]['request']['resolvedPageUrl'] = $data['raw']['bodies'][$k]['request']['pageUrl'];
                                }

                                $rawUrlData = $data['raw']['bodies'][$k]['objects'][0];
                                $processedUrlData = $data['processed'][$k];

                                $insertData = [
                                    'item_original_url' => urldecode($data['raw']['bodies'][$k]['request']['resolvedPageUrl']),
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
                                Log::error('Diffbot Crawler: URL missmatch between request and response! Requested: ' . $url . ' // Returned: ' . (isset($data['raw']['bodies'][$k]['request']['pageUrl']) ? $data['raw']['bodies'][$k]['request']['pageUrl'] : ''), $data);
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

        return 'Diffbot parsed ' . $count . ' URLs'; 
        
    }


    public function scrapeUrls($urls) 
    { 
        
        $diffBotConfig = Config::get('nextico.crawler::apis.5');
        $diffBotToken = $diffBotConfig['privateKey'];
        $baseUri = 'https://api.diffbot.com/v3/article?token=' . $diffBotToken . '&url=';
        $parser = new DiffBotArticleParser();
        $crawlUrls = [];
        $results = [];
        
        if(empty($urls)) {
            throw new ApplicationException('You need to specify an array of urls');
        }
        foreach($urls as $k => $url) {
            $crawlUrls[$k] = $baseUri . urlencode($url);
        }
        
        $data['raw'] = Crawler::crawlUrls($crawlUrls, false, true);  
        
        if(isset($data['raw']['bodies']) && !empty($data['raw']['bodies'])) {
            foreach($data['raw']['bodies'] as $k => $body) {
                $data['processed'][$k] = $parser->parse($body);
            }
        }
        
        return $data;
        
    }

    
}