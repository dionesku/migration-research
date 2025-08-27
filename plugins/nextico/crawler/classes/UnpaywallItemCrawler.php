<?php namespace Nextico\Crawler\Classes;

use Cache;
use Config;
use GuzzleHttp\Client;
use Nextico\Crawler\Classes\BaseCrawler;
use Nextico\Crawler\Classes\ScopusListParser;
use Nextico\Crawler\Classes\BaseItemSaver;
use October\Rain\Exception\ApplicationException;

class UnpaywallItemCrawler extends BaseCrawler {

    public $name = 'Unpaywall Item Crawler';
    public $apiId = 2;
    public $uri = '[[doi]]';
    public $parser = '\Nextico\Crawler\Classes\UnpaywallItemParser';
        
    /**
     * Initialize the params and allow calling classes to override them
     * @var type 
     */
    public $params = [
        'doi', 
    ];
    
    /**
     * Define the form fields specific to this crawler 
     * @var type 
     */
    public $formFields = [

        'doi' => [
            'tab' => 'Main', 
            'type' => 'text', 
            'label' => 'DOI Code',
            'required' => true,
            'dependsOn' => [
                'type',
            ],
            'trigger' => [
                'action' => 'show', 
                'field' => 'type', 
                'condition' => 'value[UnpaywallItemCrawler]',
            ],
        ],

    ];
    
    public function __construct($config = []) {
        
        $this->uri .= '?email=jazijax@hurify1.com';
        parent::__construct($this->apiId, $config);
    }
        
}

