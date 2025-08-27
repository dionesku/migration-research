<?php namespace Nextico\Crawler\Classes;

use Illuminate\Support\Carbon;
use Config;
use Nextico\Crawler\Classes\BaseParser;
use October\Rain\Exception\ApplicationException;

class DiffBotArticleParser extends BaseParser {
    
    public $apiId = 5;
    
    public $config = [

        'mappings'      => [
            'title'             => 'objects > 0 > title', 
            'abstract'          => 'objects > 0 > text',
        ],
        
        'postParseCallback'     => 'parseItemData',

    ];
    
    
    public function __construct($config = []) {
        
        $config = array_merge_recursive($this->config, $config);   
        parent::__construct($this->apiId, $config);
        
    }   
    
    
    /**
     * Parse the item data in the last step
     * @param type $data
     * @return type
     */
    public function parseItemData($data = []) {

        
        return $data;
        
    }

}

