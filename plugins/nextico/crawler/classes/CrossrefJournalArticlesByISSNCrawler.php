<?php

namespace Nextico\Crawler\Classes;

use Nextico\Crawler\Classes\BaseCrawler;
class CrossrefJournalArticlesByISSNCrawler extends BaseCrawler
{

    public $name = 'Crossref Journal Articles Crawler by Journal ISSN';
    public $apiId = 4;
    // public $uri = 'journals/[[issn]]/works?rows=[[rows]]&query=[[query]]&sort=indexed&order=asc&mailto=dragos.ionescu@nextico.ro[[from_index_date]]';
    public $uri = 'journals/[[issn]]/works?cursor=[[cursor]]&rows=[[rows]]&query=[[query]]&sort=indexed&order=asc&mailto=dragos.ionescu@nextico.ro[[from_index_date]]';
    public $parser = '\Nextico\Crawler\Classes\CrossrefListParser';

    /**
     * Initialize the params and allow calling classes to override them
     * @var type 
     */
    public $params = [
        'issn',
        'query',
        'rows',
        'cursor',
    ];

    /**
     * Define the form fields specific to this crawler 
     * @var type 
     */
    public $formFields = [

        'issn' => [
            'tab' => 'Main',
            'type' => 'text',
            'label' => 'ISSN',
            'span' => 'full',
            'default' => '',
            'required' => true,
            'placeholder' => "Input a journal ISSN to crawl it's articles",
            'dependsOn' => [
                'type',
            ],
            'trigger' => [
                'action' => 'show',
                'field' => 'type',
                'condition' => 'value[CrossrefJournalArticlesByISSNCrawler]',
            ],
        ],

        'query' => [
            'tab' => 'Main',
            'type' => 'textarea',
            'size' => 'small',
            'label' => 'Query',
            'dependsOn' => [
                'type',
            ],
            'trigger' => [
                'action' => 'show',
                'field' => 'type',
                'condition' => 'value[CrossrefJournalArticlesByISSNCrawler]',
            ],
        ],

        // 'rows' => [
        //     'tab' => 'Main',
        //     'type' => 'text',
        //     'label' => 'Rows (items per page)',
        //     'span' => 'right',
        //     'default' => 50,
        //     'dependsOn' => [
        //         'type',
        //     ],
        //     'trigger' => [
        //         'action' => 'show',
        //         'field' => 'type',
        //         'condition' => 'value[CrossrefJournalArticlesByISSNCrawler]',
        //     ],
        // ],

    ];

    /*
     * Array of pagination params 
     * The keys are the param names, the values are numbers for numeric iterations, representing the value to add for the next page  
     * or arrays of values for list iterations (eg. list of years, publisher IDs etc.)
     */
    public $paginationParams = [
        'cursor' => '*',
    ];

    public function __construct($config = [])
    {

        if (!isset($config['params']['rows']) or intval($config['params']['rows']) <= 0) {
            $config['params']['rows'] = 50;
        } else {
            $config['params']['rows'] = intval($config['params']['rows']);
        }

        if(!isset($config['params']['cursor'])) {
            $config['params']['cursor'] = $this->paginationParams['cursor'];
        }
        
        $config['params']['fq'] = isset($config['params']['item_type']) && $config['params']['item_type'] == 'info' ? 'project' : 'dataset';
        
        parent::__construct($this->apiId, $config);
    }
}
