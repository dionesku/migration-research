<?php namespace Nextico\Crawler\Classes;

use Config;
use Nextico\Crawler\Classes\BaseParser;

class CrossrefListItemParser extends BaseParser {
    
    public $apiId = 4;
    
    public $config = [
        
        'mappings' => [
            'items'    => [
                'path' => 'message',
                'childrenParser' => CrossrefItemParser::class,
                'singleChild' => true,
            ],
        ],

    ];   
    
    public function __construct($config = []) {
       
        $config = array_merge_recursive($this->config, $config);
        parent::__construct($this->apiId, $config);
        
    }
    
}

