<?php namespace Nextico\Crawler\Classes;

use Cache;
use Config;
use GuzzleHttp\Client;
use Nextico\Crawler\Classes\BaseCrawler;
use Nextico\Crawler\Classes\ScopusListCrawler;
use Nextico\Crawler\Classes\ScopusListParser;
use Nextico\Crawler\Classes\BaseItemSaver;
use October\Rain\Exception\ApplicationException;

class ScopusCrawlerByDOI extends ScopusListCrawler {

    public $name = 'Scopus Item Crawler by DOI';
    public $apiId = 1;
    public $uri = 'search/scopus?httpAccept=application/json&query=DOI([[doi]])';
    public $parser = '\Nextico\Crawler\Classes\ScopusListParser';
    
    /**
     * Initialize the params and allow calling classes to override them
     * @var type 
     */
    public $params = [
        'doi', 
    ];
    
    public $formFields = [

        'doi' => [
            'tab' => 'Main', 
            'type' => 'text', 
            'label' => 'DOI Code',
            'required' => true,
            'dependsOn' => [
                'type',
            ],
            'trigger' => [
                'action' => 'show', 
                'field' => 'type', 
                'condition' => 'value[ScopusCrawlerByDOI]',
            ],
        ],

    ];
    
    public function __construct($config = []) {
        parent::__construct($config);
    }
        
}

