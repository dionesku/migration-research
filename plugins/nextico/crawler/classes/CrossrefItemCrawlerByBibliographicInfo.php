<?php namespace Nextico\Crawler\Classes;

use Nextico\Crawler\Classes\BaseCrawler;

class CrossrefItemCrawlerByBibliographicInfo extends BaseCrawler {

    public $name = 'Crossref Item Crawler by Bilbliographic Info';
    public $apiId = 4;
    public $uri = 'works?query.bibliographic=[[query.bibliographic]]&rows=1&mailto=dragos.ionescu@nextico.ro';
    public $parser = '\Nextico\Crawler\Classes\CrossrefListParser';
        
    /**
     * Initialize the params and allow calling classes to override them
     * @var type 
     */
    public $params = [
        'query.bibliographic', 
    ];
    
    /**
     * Define the form fields specific to this crawler 
     * @var type 
     */
    public $formFields = [

        'query.bibliographic' => [
            'tab' => 'Main', 
            'type' => 'text', 
            'label' => 'Bibliographic Info',
            'required' => true,
            'dependsOn' => [
                'type',
            ],
            'trigger' => [
                'action' => 'show', 
                'field' => 'type', 
                'condition' => 'value[CrossrefItemCrawlerByBibliographicInfo]',
            ],
        ],

    ];
    
    public function __construct($config = []) {
        
        parent::__construct($this->apiId, $config);
    }
        
}

