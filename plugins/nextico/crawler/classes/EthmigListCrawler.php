<?php namespace Nextico\Crawler\Classes;

use Nextico\Crawler\Classes\BaseCrawler;

class EthmigListCrawler extends BaseCrawler {

    public $name   = 'Ethmig List Crawler';
    public $apiId  = 10;
    // public $uri    = 'api/xml-surveys/';
    public $uri    = 'storage/app/uploads/public/_ethmig/3072-ethmigsurveydataDDIPrototype-1734563770.xml';
    public $parser = '\Nextico\Crawler\Classes\EthmigListParser';

    /**
     * Initialize the params and allow calling classes to override them
     * @var type
     */
    public $params = [
        'start' => 0,
        'rows' => 10000,
    ];

    /**
     * Define the form fields specific to this crawler
     * @var type
     */
    public $formFields = [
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
                'condition' => 'value[EuiLibraryListCrawler]',
            ],
        ],
        'rows' => [
            'tab' => 'Main',
            'type' => 'text',
            'label' => 'Rows (items per page)',
            'span' => 'left',
            'default' => 10000,
            'dependsOn' => [
                'type',
            ],
            'trigger' => [
                'action' => 'show',
                'field' => 'type',
                'condition' => 'value[EuiLibraryListCrawler]',
            ],
        ],
    ];

    /*
     * Array of pagination params
     * The keys are the param names, the values are numbers for numeric iterations, representing the value to add for the next page
     * or arrays of values for list iterations (eg. list of years, publisher IDs etc.)
     */
    public $paginationParams = [
        'start' => 0
    ];

    public function __construct($config = [])
    {
        $config['params']['start'] = 0;
        $config['params']['rows'] = 10000; // this resourse doesn't have pagination, so we need to get all the data at once
        parent::__construct($this->apiId, $config);
    }

}

