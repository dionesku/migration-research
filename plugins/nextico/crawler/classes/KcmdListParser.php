<?php namespace Nextico\Crawler\Classes;

use Config;
use Nextico\Crawler\Classes\BaseParser;

class KcmdListParser extends BaseParser {
    
    public $apiId = 1;
    
    public $config = [
        
        'mappings' => [
            'items'    => [
                'path' => 'result > results',
                'childrenParser' => KcmdItemParser::class,
            ],
            'total_items' => 'result > count',
        ],

    ];   
    
    public function __construct($config = []) {
       
        $config = array_merge_recursive($this->config, $config);
        parent::__construct($this->apiId, $config);
        
    }
    
}

