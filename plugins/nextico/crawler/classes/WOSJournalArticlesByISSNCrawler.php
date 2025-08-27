<?php namespace Nextico\Crawler\Classes;

use Nextico\Crawler\Classes\WOSBaseCrawler;

class WOSJournalArticlesByISSNCrawler extends WOSBaseCrawler {

    public $name = 'WoS Journal Articles Crawler by Journal ISSN';
    public $uri = '';
    public $parser = '\Nextico\Crawler\Classes\WOSListParser';
    
    /**
     * Initialize the params and allow calling classes to override them
     * @var type 
     */
    public $params = [
        'issn', 
        'start', 
        'rows', 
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
                'condition' => 'value[WOSJournalArticlesByISSNCrawler]',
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
                'condition' => 'value[WOSJournalArticlesByISSNCrawler]',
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
                'condition' => 'value[WOSJournalArticlesByISSNCrawler]',
            ],
        ],

    ];
    
    
}

