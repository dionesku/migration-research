<?php namespace Nextico\Crawler\Classes;

use Cache;
use Config;
use GuzzleHttp\Client;
use Nextico\Crawler\Classes\BaseCrawler;
use Nextico\Crawler\Classes\ScopusListParser;
use Nextico\Crawler\Classes\BaseItemSaver;
use October\Rain\Exception\ApplicationException;

class CrossrefItemCrawler extends BaseCrawler {

    public $name = 'Crossref Item Crawler';
    public $apiId = 4;
    public $uri = 'works/[[doi]]';
    public $parser = '\Nextico\Crawler\Classes\CrossrefListItemParser';
        
    /**
     * Initialize the params and allow calling classes to override them
     * @var type 
     */
    public $params = [
        'doi', 
    ];
    
    /**
     * Define the form fields specific to this crawler 
     * @var type 
     */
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
                'condition' => 'value[CrossrefItemCrawler]',
            ],
        ],

    ];
    
    public function __construct($config = []) {
        
        parent::__construct($this->apiId, $config);
    }
        
}

