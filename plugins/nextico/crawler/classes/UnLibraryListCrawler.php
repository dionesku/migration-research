<?php namespace Nextico\Crawler\Classes;

use Nextico\Crawler\Classes\BaseCrawler;

// 1) reports:      author is UNHCR: https://digitallibrary.un.org/search?ln=en&p=author%3AUNHCR&f=&action_search=Search&rm=&ln=en&sf=&so=d&rg=50&c=United+Nations+Digital+Library+System&of=hb&fti=0&fct__1=Reports&fti=0&fct__1=Reports
// 2) publications: author is UNHCR: https://digitallibrary.un.org/search?ln=en&p=author%3AUNHCR&f=&rm=&ln=en&sf=&so=d&rg=50&c=United+Nations+Digital+Library+System&of=hb&fti=0&fct__1=Publications&fti=0
// 4) reports:                       https://digitallibrary.un.org/search?ln=en&p=migration+OR+refugee+OR+immigration+OR+emigration+OR+%22displaced+person%22++OR+%E2%80%9Cunaccompanied+minor%E2%80%9D+OR+%22human+trafficking%22+OR+%22smuggling+in++persons%22+OR+%22trafficking+in+persons%22+OR+%E2%80%9Chuman+smuggling%22+OR+asylum&f=&rm=&ln=en&sf=&so=d&rg=50&c=United+Nations+Digital+Library+System&of=hb&fti=0&fct__1=Reports&fti=0

class UnLibraryListCrawler extends BaseCrawler {

    public $name   = 'UN Library List Crawler';
    public $apiId  = 7;
    public $uri    = 'search?ln=en&p=[[search_string]]&f=&rm=&ln=en&sf=latest+first&so=[[sort]]&rg=[[rows]]&jrec=[[start]]&c=United+Nations+Digital+Library+System&of=xo&fti=0&fct__1=[[resource_type]]&fti=0&fct__1=[[resource_type]]';
    public $parser = '\Nextico\Crawler\Classes\UnLibraryListParser';

    /**
     * Initialize the params and allow calling classes to override them
     * @var type
     */
    public $params = [
        'search_string',
        'resource_type',
        'sort',
        'rows',
        'start', 
    ];

    /**
     * Define the form fields specific to this crawler
     * @var type
     */
    public $formFields = [
        'search_string' => [
            'tab' => 'Main',
            'type' => 'textarea',
            'size' => 'small',
            'label' => 'Search string',
            'required' => true,
            'dependsOn' => [
                'type',
            ],
            'trigger' => [
                'action' => 'show',
                'field' => 'type',
                'condition' => 'value[UnLibraryListCrawler]',
            ],
        ],
        'resource_type' => [
            'tab' => 'Main',
            'type' => 'dropdown',
            'label' => 'Resource Type',
            'required' => true,
            'span' => 'left',
            'options' => [
                'Reports' => 'Reports',
                'Publications' => 'Publications',
            ],
            'dependsOn' => [
                'type',
            ],
            'trigger' => [
                'action' => 'show',
                'field' => 'type',
                'condition' => 'value[UnLibraryListCrawler]',
            ],
        ],
        'sort' => [
            'tab' => 'Main',
            'type' => 'dropdown',
            'label' => 'Sort order',
            'span' => 'right',
            'options' => [
                'd' => 'Descending',
                'a' => 'Ascending',
            ],
            'dependsOn' => [
                'type',
            ],
            'trigger' => [
                'action' => 'show',
                'field' => 'type',
                'condition' => 'value[UnLibraryListCrawler]',
            ],
        ],
        'start' => [
            'tab' => 'Main',
            'type' => 'text',
            'label' => 'Start',
            'span' => 'right',
            'default' => 0,
            'dependsOn' => [
                'type',
            ],
            'trigger' => [
                'action' => 'show',
                'field' => 'type',
                'condition' => 'value[UnLibraryListCrawler]',
            ],
        ],
        'rows' => [
            'tab' => 'Main',
            'type' => 'text',
            'label' => 'Rows (items per page)',
            'span' => 'left',
            'default' => 100,
            'dependsOn' => [
                'type',
            ],
            'trigger' => [
                'action' => 'show',
                'field' => 'type',
                'condition' => 'value[UnLibraryListCrawler]',
            ],
        ],
    ];

    /*
     * Array of pagination params
     * The keys are the param names, the values are numbers for numeric iterations, representing the value to add for the next page
     * or arrays of values for list iterations (eg. list of years, publisher IDs etc.)
     */
    public $paginationParams = [
        'start' => 100
    ];

    public function __construct($config = [])
    {
        // when we do the crawling, if we have the $config['params']['rows'] set,
        // we use it to initialise the pagination with it
        if(isset($config['params']['rows'])) {
            $this->paginationParams['start'] = $config['params']['rows'];
        }

        parent::__construct($this->apiId, $config);
    }

    /**
     * Perform more complex pagination processing than simply adding the $paginationParams['start']
     */
    public function processPagination($config, $key)
    {
        $newStart = $config['params']['start'] + $config['params']['rows'];
        $step = $this->paginationParams['start'];
        $config['params']['start'] = intval((floor($newStart / $step) * $step) + 1);

        return $config;
    }

}

