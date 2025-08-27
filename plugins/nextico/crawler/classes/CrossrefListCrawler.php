<?php

namespace Nextico\Crawler\Classes;

use Cache;
use Config;
use GuzzleHttp\Client;
use Nextico\Crawler\Classes\BaseCrawler;
use Nextico\Crawler\Classes\CrossrefListParser;
use Nextico\Crawler\Classes\BaseItemSaver;
use October\Rain\Exception\ApplicationException;

class CrossrefListCrawler extends BaseCrawler
{

    public $name = 'Crossref List Crawler';
    public $apiId = 4;
    // public $uri = 'types/[[item_type]]/works?offset=[[start]]&rows=[[rows]]&query=[[query]]&sort=indexed&order=asc&mailto=dragos.ionescu@nextico.ro[[from_index_date]]';
    public $uri = 'types/[[item_type]]/works?cursor=[[cursor]]&rows=[[rows]]&query=[[query]]&sort=indexed&order=asc&mailto=dragos.ionescu@nextico.ro[[from_index_date]]';
    public $parser = '\Nextico\Crawler\Classes\CrossrefListParser';

    /**
     * Initialize the params and allow calling classes to override them
     * @var type 
     */
    public $params = [
        'item_type',
        'query',
        'rows',
        'cursor',
    ];

    /**
     * Define the form fields specific to this crawler 
     * @var type 
     */
    public $formFields = [

        'item_type' => [
            'tab' => 'Main',
            'type' => 'dropdown',
            'label' => 'Item Type',
            'required' => true,
            'options' => [
                '' => 'Any',
                'journal-article' => 'Journal Article',
                'book' => 'Book',
                'book-chapter' => 'Book Chapter',
                'dataset' => 'Data Set',
            ],
            'dependsOn' => [
                'type',
            ],
            'trigger' => [
                'action' => 'show',
                'field' => 'type',
                'condition' => 'value[CrossrefListCrawler]',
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
                'condition' => 'value[CrossrefListCrawler]',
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
        //         'condition' => 'value[CrossrefListCrawler]',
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

        if (isset($config['params']['item_type']) && empty($config['params']['item_type'])) {
            // $this->uri = 'works?offset=[[start]]&rows=[[rows]]&query=[[query]]&sort=indexed&order=asc&mailto=dragos.ionescu@nextico.ro[[from_index_date]]';
            $this->uri = 'works?cursor=[[cursor]]&rows=[[rows]]&query=[[query]]&sort=indexed&order=asc&mailto=dragos.ionescu@nextico.ro[[from_index_date]]';
        }

        parent::__construct($this->apiId, $config);
    }
}
