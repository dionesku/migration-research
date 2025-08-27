<?php

namespace Nextico\Crawler\Classes\Common;

use Cache;
use Config;
use DB;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Promise;
use GuzzleHttp\Cookie\CookieJar;
use Nextico\Crawler\Models\Crawler as CrawlerModel;
use Psr\Http\Message\ResponseInterface;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\TransferStats;
use Log;

/**
 * Common functionality for crawling 
 * 
 */
class Crawler
{

    /**
     * Execute a deep crawl based on the selected crawler type and params 
     * 
     * @param array $params Set in the specific crawler model 
     * @param string $crawlerType Crawler type, as defined in Config::get('nextico.crawler::crawlers') 
     * @param bool $parseData Weather to parse the returned data or not 
     * @param bool $importData  Weather to import the data for the current page 
     * @param bool $fullCrawl Weather do the full crawl and import the data for all pages  
     */
    public static function deepCrawl($config, $output = null, $refreshCache = false)
    {
        $crawler = CrawlerModel::getCrawlerInstance($config['crawlerType'], $config);
        $res = $crawler->deepCrawl([], $output, $refreshCache);

        return $res;
    }

    /**
     * Crawl a URL and follow redirects to the last one
     * 
     * @param type $uri The start uri to crawl 
     * @param type $onlyFinalUrl Weather to crawl for the whole response or just the final url  
     * 
     * @return string the body of the result or the final url 
     */
    public static function crawlUrls($uris, $onlyFinalUrl = false, $useCache = true, $headers = [])
    {

        $cacheStore = Cache::store(Config::get('nextico.crawler::urls_cache_store'));
        $cacheTime = Config::get('nextico.crawler::urls_cache_time');

        $requestOptions = [
            'timeout'  => 15.0,
        ];

        $client = new GuzzleClient($requestOptions);

        try {
            // enable cookies 
            $jar = new CookieJar;

            if ($onlyFinalUrl) {
                $callType = 'HEAD';
            } else {
                $callType = 'GET';
            }

            $promises = [];
            $guzzleUrlArray = [];
            $data['uris'] = [];
            $data['bodies'] = [];

            foreach ($uris as $k => $uri) {

                $cacheKey = $uri;

                // manual hack for elsevier urls to bypass their redirect block 
                $uri = str_replace([
                    'http://linkinghub.elsevier.com/retrieve/pii/',
                    'https://linkinghub.elsevier.com/retrieve/pii/',
                ], 'https://www.sciencedirect.com/science/article/pii/', $uri);

                $uriCachedData = $cacheStore->get($cacheKey);

                if ($useCache && $uriCachedData) {
                    $data['uris'][$k] = $uriCachedData['uri'];

                    if (isset($uriCachedData['body'])) {
                        $data['bodies'][$k] = $uriCachedData['body'];
                    }
                    // if we already have a body for this uri, 
                    // or if we only want the uri, skip the rest
                    if (isset($uriCachedData['body']) || $onlyFinalUrl) {
                        continue;
                    }
                }

                $guzzleCallOptions = [
                    //'debug' => true,
                    'cookies' => $jar,
                    'on_stats' => function (TransferStats $stats) use (&$guzzleUrlArray, $k) {
                        $guzzleUrlArray[$k] = $stats->getEffectiveUri();
                    }
                ];

                if (!empty($headers)) {
                    $guzzleCallOptions['headers'] = $headers;
                }

                $guzzleCallOptions['headers']['User-Agent'] = \Campo\UserAgent::random();

                $promises[$k] = $client->requestAsync($callType, $uri, $guzzleCallOptions);
            }

            if (!empty($promises)) {
                $results = Promise\settle($promises)->wait();

                foreach ($results as $k => $result) {

                    $cacheKey = $uris[$k];
                    $uriCachedData = [];

                    if ($result['state'] == 'fulfilled' && isset($result['value'])) {

                        $res = $result['value'];

                        // hold the data to be cached for each uri


                        $data['uris'][$k] = self::processGuzzleUrl($guzzleUrlArray[$k], $uris[$k]);
                        $data['bodies'][$k] = null;

                        if (!$onlyFinalUrl) {

                            $isJson = false;
                            $contentType = $res->getHeader('Content-Type');
                            if (isset($contentType[0]) && stripos($contentType[0], 'application/json') !== false) {
                                $isJson = true;
                            }

                            // (string) casting is very important in order to get the actual content 
                            // otherwise we get the Stream 
                            $body = (string)$res->getBody();

                            if ($isJson && !empty($body)) {
                                $body = json_decode($body, true);
                            }
                            $data['bodies'][$k] = $body;
                        }
                    } else {
                        $data['uris'][$k] = null;
                        $data['bodies'][$k] = null;
                        $uriCachedData['message'] = $result['reason']->getMessage();
                    }

                    if ($useCache) {
                        $uriCachedData['uri'] = $data['uris'][$k];
                        $uriCachedData['body'] = $data['bodies'][$k];
                        $cacheStore->put($cacheKey, $uriCachedData, $cacheTime);
                    }
                }
            }
        } catch (RequestException $ex) {
            Log::error($ex->getMessage());
        } catch (Exception $ex) {
            Log::error($ex->getMessage());
        }

        return $data;
    }

    /**
     * Extract the final url from the Guzzle obbject, after following all the redirects 
     * 
     * @param object $guzzleUrlObject
     * @param string $uri 
     * @return string
     */
    public static function processGuzzleUrl($guzzleUrlObject, $uri = '')
    {
        $url = $uri;
        if (!empty($guzzleUrlObject)) {
            $url = $guzzleUrlObject->getScheme() . '://' . $guzzleUrlObject->getHost();
            if ($guzzleUrlObject->getPort()) {
                $url .= ':' . $guzzleUrlObject->getPort();
            }

            $url .= $guzzleUrlObject->getPath();

            if ($guzzleUrlObject->getQuery()) {
                $url .= '?' . $guzzleUrlObject->getQuery();
            }
        }
        return $url;
    }
}
