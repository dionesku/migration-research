<?php namespace Nextico\Crawler\Classes;

use Config;
use Nextico\Crawler\Classes\BaseParser;

class WOSListParser extends BaseParser {
    
    public $apiId = 6;
    
    public $config = [
        
        'mappings' => [
            'recordsFound' => 'recordsFound',
            'items'    => [
                'path' => 'items',
                'childrenParser' => WOSItemParser::class,
            ]
        ],

    ];   
    
    public function __construct($config = []) {
       
        $config = array_merge_recursive($this->config, $config);
        parent::__construct($this->apiId, $config);
        
    }
    
}

