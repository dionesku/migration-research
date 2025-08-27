<?php namespace Nextico\Crawler\Classes;

use Cache;
use Config;
use GuzzleHttp\Client;
use Nextico\Crawler\Classes\BaseCrawler;
use Nextico\Crawler\Classes\ScopusListCrawler;
use Nextico\Crawler\Classes\ScopusListParser;
use Nextico\Crawler\Classes\BaseItemSaver;
use October\Rain\Exception\ApplicationException;

class ScopusCrawlerByPublicationId extends ScopusListCrawler {

    public $name = 'Scopus Crawler by Publication id';
    public $apiId = 1;
    public $uri = 'search/scopus?query=SRCID([[publication_id]])&start=[[start]]&httpAccept=application/json';
    public $parser = '\Nextico\Crawler\Classes\ScopusListParser';
    
    /**
     * Initialize the params and allow calling classes to override them
     * @var type 
     */
    public $params = [
        'publication_id', 
        'start' => 0,
    ];
    
    /*
     * Array of pagination params 
     * The keys are the param names, the values are numbers for numeric iterations, representing the value to add for the next page  
     * or arrays of values for list iterations (eg. list of years, publisher IDs etc.)
     */
    public $paginationParams = [
        'start' => 25
    ];
    
    public $formFields = [

        'publication_id' => [
            'tab' => 'Main', 
            'type' => 'text', 
            'label' => 'Publication ID',
            'required' => true,
            'dependsOn' => [
                'type',
            ],
            'trigger' => [
                'action' => 'show', 
                'field' => 'type', 
                'condition' => 'value[ScopusCrawlerByPublicationId]',
            ],
        ],
        
        'start' => [
            'tab' => 'Main', 
            'type' => 'text', 
            'label' => 'Start',
            'default' => 0,
            'dependsOn' => [
                'type',
            ],
            'trigger' => [
                'action' => 'show', 
                'field' => 'type', 
                'condition' => 'value[ScopusCrawlerByPublicationId]',
            ],
        ],
    ];
    
    public function __construct($config = []) {
        parent::__construct($config);
    }
        
}

