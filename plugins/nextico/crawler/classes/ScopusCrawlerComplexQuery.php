<?php namespace Nextico\Crawler\Classes;

use Cache;
use Config;
use GuzzleHttp\Client;
use Nextico\Crawler\Classes\BaseCrawler;
use Nextico\Crawler\Classes\ScopusListParser;
use Nextico\Crawler\Classes\BaseItemSaver;
use October\Rain\Exception\ApplicationException;

class ScopusCrawlerComplexQuery extends ScopusListCrawler {

    public $name = 'Scopus Complex Query Crawler';
    public $apiId = 1;
    public $uri = 'search/scopus?query=[[query]]&start=[[start]]&date=[[date]]&httpAccept=application/json';
    public $parser = '\Nextico\Crawler\Classes\ScopusListParser';
    
    /**
     * Initialize the params and allow calling classes to override them
     * @var type 
     */
    public $params = [
        'date',
        'query', 
        'start' => 0,
    ];
    
    /*
     * Array of pagination params 
     * The keys are the param names, the values are numbers for numeric iterations, representing the value to add for the next page  
     * or arrays of values for list iterations (eg. list of years, publisher IDs etc.)
     */
    public $paginationParams = [
        'start' => 25,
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
                'condition' => 'value[ScopusCrawlerComplexQuery]',
            ],
        ],
        
        'date' => [
            'tab' => 'Main', 
            'type' => 'text', 
            'label' => 'Year(s)',
            'commentAbove' => 'Input one year, or a range of yers separate by dash, eg. 2002-2007',
            'dependsOn' => [
                'type',
            ],
            'trigger' => [
                'action' => 'show', 
                'field' => 'type', 
                'condition' => 'value[ScopusCrawlerComplexQuery]',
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
                'condition' => 'value[ScopusCrawlerComplexQuery]',
            ],
        ],
    ];
    
    public function __construct($config = []) {

        if(isset($config['params']['date']) && !empty($config['params']['date'])) {
            // remove all potential spaces 
            $config['params']['date'] = str_replace(' ', '', $config['params']['date']);
            
            // if incorrect param, reset it 
            if(!preg_match('#^[\d]{4}(-[\d]{4})?$#', $config['params']['date'])) {
                $config['params']['date'] = '';
                unset($this->paginationParams['date']);
            }
            else {
                $dates = explode('-', $config['params']['date']);
                if(count($dates) == 2) {
                    $years = range($dates[0], $dates[1]);
                }
                else {
                    $years = [$dates[0]];
                }
                $config['params']['date'] = $years;
            }
        }

        parent::__construct($config);
    }
        
}

