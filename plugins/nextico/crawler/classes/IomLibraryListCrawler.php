<?php
namespace Nextico\Crawler\Classes;

use Nextico\Crawler\Classes\BaseCrawler;

class IomLibraryListCrawler extends BaseCrawler
{

    public $name   = 'IOM Library List Crawler';
    public $apiId  = 9;
    public $parser = '\Nextico\Crawler\Classes\IomLibraryListParser';

    // https://publications.iom.int/feeds/book-export-all.xml            - Will show all the books but produces 6.6MB of xml file. This is only good for first time importing.
    // https://publications.iom.int/feeds/book-export-all.xml?year=2020  - Limits the result by year. Good for bulk updating by year.
    // https://publications.iom.int/feeds/book-export.xml                - Only shows the latest 20 books. This URL should be used to get the latest books automatically.

    public $uri = '[[query_url]]?year=[[year]]';

    /**
     * Initialize the params and allow calling classes to override them
     * @var type
     */
    public $params = [
        'query_url',
        'year',
        // 'rows',
        // 'start',
    ];

    /**
     * Define the form fields specific to this crawler
     * @var type
     */
    public $formFields = [
        'query_url' => [
            'tab' => 'Main',
            'type' => 'text',
            'label' => 'Query Url',
            'required' => true,
            'span' => 'full',
            'placeholder' => 'feeds/book-export.xml',
            'dependsOn' => [
                'type',
            ],
            'trigger' => [
                'action' => 'show',
                'field' => 'type',
                'condition' => 'value[IomLibraryListCrawler]',
            ],
        ],
        'year' => [
            'tab' => 'Main',
            'type' => 'text',
            'span' => 'full',
            'label' => 'Year',
            'required' => false,
            'dependsOn' => [
                'type',
            ],
            'trigger' => [
                'action' => 'show',
                'field' => 'type',
                'condition' => 'value[IomLibraryListCrawler]',
            ],
        ],
        // 'start' => [
        //     'tab' => 'Main',
        //     'type' => 'text',
        //     'label' => 'Start',
        //     'span' => 'right',
        //     'default' => 0,
        //     'dependsOn' => [
        //         'type',
        //     ],
        //     'trigger' => [
        //         'action' => 'show',
        //         'field' => 'type',
        //         'condition' => 'value[IomLibraryListCrawler]',
        //     ],
        // ],
        // 'rows' => [
        //     'tab' => 'Main',
        //     'type' => 'text',
        //     'label' => 'Rows (items per page)',
        //     'span' => 'left',
        //     'default' => 100,
        //     'dependsOn' => [
        //         'type',
        //     ],
        //     'trigger' => [
        //         'action' => 'show',
        //         'field' => 'type',
        //         'condition' => 'value[IomLibraryListCrawler]',
        //     ],
        // ],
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
        if (isset($config['params']['rows']))
        {
            $this->paginationParams['start'] = $config['params']['rows'];
        }

        parent::__construct($this->apiId, $config);
    }

}

