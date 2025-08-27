<?php namespace Nextico\Crawler\Classes;

use Cache;
use Config;
use GuzzleHttp\Client;
use Nextico\Crawler\Classes\BaseCrawler;
use Nextico\Crawler\Classes\ScopusListParser;
use Nextico\Crawler\Classes\BaseItemSaver;
use October\Rain\Exception\ApplicationException;

class DiffBotArticlesCrawler extends BaseCrawler {

    public $name = 'DiffBot Aritcle Crawler';
    public $apiId = 5;
    public $uri = 'article?url=[[article_url]]';
    public $parser = '\Nextico\Crawler\Classes\DiffBotArticleParser';
        
    /**
     * Initialize the params and allow calling classes to override them
     * @var type 
     */
    public $params = [
        'article_url', 
    ];
    
    /**
     * Define the form fields specific to this crawler 
     * @var type 
     */
    public $formFields = [

        'article_url' => [
            'tab' => 'Main', 
            'type' => 'text', 
            'label' => 'Article URL',
            'required' => true,
            'dependsOn' => [
                'type',
            ],
            'trigger' => [
                'action' => 'show', 
                'field' => 'type', 
                'condition' => 'value[DiffBotArticlesCrawler]',
            ],
        ],

    ];
    
    public function __construct($config = []) 
    {
        parent::__construct($this->apiId, $config);
        
        $this->uri .= '&token=' . $this->apiConfig['privateKey'];
    }
        
}

