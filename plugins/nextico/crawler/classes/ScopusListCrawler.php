<?php namespace Nextico\Crawler\Classes;

use Cache;
use Config;
use GuzzleHttp\Client;
use Nextico\Crawler\Classes\BaseCrawler;
use Nextico\Crawler\Classes\ScopusListParser;
use Nextico\Crawler\Classes\BaseItemSaver;
use October\Rain\Exception\ApplicationException;

class ScopusListCrawler extends BaseCrawler {

    public $name = 'Scopus Generic Query Crawler';
    public $apiId = 1;
    public $uri = 'search/scopus?query=[[query]]&start=[[start]]&httpAccept=application/json';
    public $parser = '\Nextico\Crawler\Classes\ScopusListParser';
    
    /**
     * Initialize the params and allow calling classes to override them
     * @var type 
     */
    public $params = [
        'query', 
        'start' => 0,
    ];
    
    /**
     * Define the form fields specific to this crawler 
     * @var type 
     */
    public $formFields = [

        'query' => [
            'tab' => 'Main', 
            'type' => 'textarea', 
            'size' => 'small',
            'label' => 'Query',
            'required' => true,
            'dependsOn' => [
                'type',
            ],
            'trigger' => [
                'action' => 'show', 
                'field' => 'type', 
                'condition' => 'value[ScopusListCrawler]',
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
                'condition' => 'value[ScopusListCrawler]',
            ],
        ],
    ];
    
    public function __construct($config = []) {
        
        if(isset($this->paginationParams['start']) && is_numeric($this->paginationParams['start'])) {
           // $this->paginationParams['start'] = range($this->paginationParams['start'], 4975, 25);
        }
        if(isset($config['params'])) {
            $config['params'] = current($this->iterateArrayToMatrix($config['params']));
        }
        
        parent::__construct($this->apiId, $config);
    }
        
}

