<?php namespace Nextico\Crawler\Classes;

use Cache;
use Config;
use GuzzleHttp\Client;
use Nextico\Crawler\Classes\BaseCrawler;
use Nextico\Crawler\Classes\ScopusListCrawler;
use Nextico\Crawler\Classes\ScopusListParser;
use Nextico\Crawler\Classes\BaseItemSaver;
use October\Rain\Exception\ApplicationException;

class ScopusCrawlerByPublicationName extends ScopusListCrawler {

    public $name = 'Scopus Crawler by Publication Name';
    public $apiId = 1;
    public $uri = 'search/scopus?query=SRCTITLE({[[publication_name]]})&start=[[start]]&httpAccept=application/json';
    public $parser = '\Nextico\Crawler\Classes\ScopusListParser';
    
    /**
     * Initialize the params and allow calling classes to override them
     * @var type 
     */
    public $params = [
        'publication_name', 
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

        'publication_name' => [
            'tab' => 'Main', 
            'type' => 'text', 
            'label' => 'Publication Name',
            'required' => true,
            'dependsOn' => [
                'type',
            ],
            'trigger' => [
                'action' => 'show', 
                'field' => 'type', 
                'condition' => 'value[ScopusCrawlerByPublicationName]',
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
                'condition' => 'value[ScopusCrawlerByPublicationName]',
            ],
        ],
    ];
    
    public function __construct($config = []) {
        parent::__construct($config);
    }
        
}

