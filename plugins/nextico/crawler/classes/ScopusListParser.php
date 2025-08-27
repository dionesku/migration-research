<?php namespace Nextico\Crawler\Classes;

use Config;
use Nextico\Crawler\Classes\BaseParser;
use Nextico\Crawler\Classes\ScopusItemParser;
use October\Rain\Exception\ApplicationException;

class ScopusListParser extends BaseParser {
    
    public $apiId = 1;
    
    public $config = [
        
        'mappings' => [
            'items'    => [
                'path' => 'search-results > entry',
                'childrenParser' => ScopusItemParser::class,
            ],
        ],

    ];   
    
    public function __construct($config = []) {
       
        $config = array_merge_recursive($this->config, $config);
        parent::__construct($this->apiId, $config);
        
    }
    
}

