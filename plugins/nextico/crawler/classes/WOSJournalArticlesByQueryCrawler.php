<?php namespace Nextico\Crawler\Classes;

use Nextico\Crawler\Classes\WOSBaseCrawler;

class WOSJournalArticlesByQueryCrawler extends WOSBaseCrawler {

    public $name = 'WoS Journal Articles Crawler by Journal ISSN';
    public $uri = 'esti/wokmws/ws/WokSearch';
    public $parser = '\Nextico\Crawler\Classes\WOSListParser';
    
    /**
     * Initialize the params and allow calling classes to override them
     * @var type 
     */
    public $params = [
        'query',
        'start', 
        'rows', 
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
            'dependsOn' => [
                'type',
            ],
            'trigger' => [
                'action' => 'show', 
                'field' => 'type', 
                'condition' => 'value[WOSJournalArticlesByQueryCrawler]',
            ],
        ],
        
        'start' => [
            'tab' => 'Main', 
            'type' => 'text', 
            'label' => 'Start',
            'span' => 'left',
            'default' => 1,
            'dependsOn' => [
                'type',
            ],
            'trigger' => [
                'action' => 'show', 
                'field' => 'type', 
                'condition' => 'value[WOSJournalArticlesByQueryCrawler]',
            ],
        ],
        
        'rows' => [
            'tab' => 'Main', 
            'type' => 'text', 
            'label' => 'Rows (items per page)',
            'span' => 'right',
            'default' => 10,
            'dependsOn' => [
                'type',
            ],
            'trigger' => [
                'action' => 'show', 
                'field' => 'type', 
                'condition' => 'value[WOSJournalArticlesByQueryCrawler]',
            ],
        ],

    ];
    
}

