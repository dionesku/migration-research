<?php
namespace Nextico\Crawler\Classes;

use Nextico\Crawler\Classes\BaseCrawler;

class EuiLibraryListCrawler extends BaseCrawler
{

    public $name   = 'EUI Library List Crawler';
    public $apiId  = 8;
    public $parser = '\Nextico\Crawler\Classes\EuiLibraryListParser';

    public $uri        = 'search/select/q=[[search_string]]&fl=title,author,dc.type,dc.title,dc.rights,dc.publisher,dc.contributor.author,dc.description.abstract,dc.description.tableofcontents,dc.identifier.issue,dc.identifier.volume,dc.identifier.startpage,dc.identifier.endpage,dc.identifier.issn,dc.identifier.isbn,dc.identifier.doi,dc.identifier.uri,dc.identifier.citation,dc.identifier.other,dc.relation.uri,dc.relation.ispartof,dc.relation.ispartofseries,dc.date.available,dc.date.issued,dc.language.iso&rows=[[rows]]&start=[[start]]';
    public $uri_type_b = 'search/select/q=*:*&fq=dc.subject:[[search_string]]%20OR%20fq=dc.subject.other:[[search_string]]&fl=title,author,dc.type,dc.title,dc.rights,dc.publisher,dc.contributor.author,dc.description.abstract,dc.description.tableofcontents,dc.identifier.issue,dc.identifier.volume,dc.identifier.startpage,dc.identifier.endpage,dc.identifier.issn,dc.identifier.isbn,dc.identifier.doi,dc.identifier.uri,dc.identifier.citation,dc.identifier.other,dc.relation.uri,dc.relation.ispartof,dc.relation.ispartofseries,dc.date.available,dc.date.issued,dc.language.iso&sort=dc.date.issued_dt+desc&start=[[start]]&rows=[[rows]]';

    /**
     * Initialize the params and allow calling classes to override them
     * @var type
     */
    public $params = [
        'search_string',
        'query_type',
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
            'span' => 'full',
            'size' => 'small',
            'label' => 'Search string',
            'required' => true,
            'dependsOn' => [
                'type',
            ],
            'trigger' => [
                'action' => 'show',
                'field' => 'type',
                'condition' => 'value[EuiLibraryListCrawler]',
            ],
        ],
        'query_type' => [
            'tab' => 'Main',
            'type' => 'dropdown',
            'label' => 'Query Type',
            'required' => true,
            'span' => 'full',
            'options' => [
                'type-a' => 'By search string',
                'type-b' => 'By filter',
            ],
            'dependsOn' => [
                'type',
            ],
            'trigger' => [
                'action' => 'show',
                'field' => 'type',
                'condition' => 'value[EuiLibraryListCrawler]',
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
                'condition' => 'value[EuiLibraryListCrawler]',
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
        'start' => 100
    ];

    public function __construct($config = [])
    {
        // when we do the crawling, if we have the $config['params']['rows'] set,
        // we use it to initialise the pagination with it
        if (isset($config['params']['rows'])) {
            $this->paginationParams['start'] = $config['params']['rows'];
        }

        if (isset($config['params']['query_type']) && $config['params']['query_type'] == 'type-b')
        {
            $this->uri = $this->uri_type_b;
        }

        parent::__construct($this->apiId, $config);
    }

    // /**
    //  * Perform more complex pagination processing than simply adding the $paginationParams['start']
    //  */
    // public function processPagination($config, $key)
    // {
    //     $newStart = $config['params']['start'] + $config['params']['rows'];
    //     $step = $this->paginationParams['start'];
    //     $config['params']['start'] = intval((floor($newStart / $step) * $step) + 1);

    //     return $config;
    // }

}

