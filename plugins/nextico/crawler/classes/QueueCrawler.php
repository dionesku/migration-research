<?php namespace Nextico\Crawler\Classes;

use Cache;
use Config;
use Illuminate\Support\Facades\Queue;
use Log;
use Nextico\Crawler\Classes\BaseCrawler;
use October\Rain\Exception\ApplicationException;


class QueueCrawler {
    
    public function __construct() {
        
        
        
        
    }
    
    
    public function queueFullImport($job, $data) {
        
        
        Log::info([
            'queue job' =>  'full crawl', 
            'data' => $data,
        ]);
        
        return true;
        
    }
    
    
    
}