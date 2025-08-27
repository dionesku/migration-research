<?php namespace Nextico\Crawler\Classes;

use Cache;
use Config;
use GuzzleHttp\Client;
use Nextico\Crawler\Classes\BaseCrawler;
use Nextico\Crawler\Classes\KcmdListParser;
use Nextico\Crawler\Classes\BaseItemSaver;
use October\Rain\Exception\ApplicationException;

class KcmdListCrawler extends BaseCrawler {

    public $name = 'KCMD List Crawler';
    public $apiId = 3;
    public $uri = 'info/api/3/action/package_search?rows=[[rows]]&start=[[start]]&fq=package_type:[[fq]]';
    public $parser = '\Nextico\Crawler\Classes\KcmdListParser';
    
    /**
     * Initialize the params and allow calling classes to override them
     * @var type 
     */
    public $params = [
        'item_type', 
        'start', 
        'rows', 
        'fq',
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
                'data' => 'Data Set',
                'info' => 'Project', 
            ],
            'dependsOn' => [
                'type',
            ],
            'trigger' => [
                'action' => 'show', 
                'field' => 'type', 
                'condition' => 'value[KcmdListCrawler]',
            ],
        ],
        
        'start' => [
            'tab' => 'Main', 
            'type' => 'text', 
            'label' => 'Start',
            'span' => 'left',
            'default' => 0,
            'dependsOn' => [
                'type',
            ],
            'trigger' => [
                'action' => 'show', 
                'field' => 'type', 
                'condition' => 'value[KcmdListCrawler]',
            ],
        ],
        
        'rows' => [
            'tab' => 'Main', 
            'type' => 'text', 
            'label' => 'Rows (items per page)',
            'span' => 'right',
            'default' => 50,
            'dependsOn' => [
                'type',
            ],
            'trigger' => [
                'action' => 'show', 
                'field' => 'type', 
                'condition' => 'value[KcmdListCrawler]',
            ],
        ],

    ];
    
    /*
     * Array of pagination params 
     * The keys are the param names, the values are numbers for numeric iterations, representing the value to add for the next page  
     * or arrays of values for list iterations (eg. list of years, publisher IDs etc.)
     */
    public $paginationParams = [
        'start' => 50
    ];
    
    public function __construct($config = []) {
        
        if(!isset($config['params']['start']) or intval($config['params']['start']) < 0) {
            $config['params']['start'] = 0;
        }
        else {
            $config['params']['start'] = intval($config['params']['start']); 
        }
        
        if(!isset($config['params']['rows']) or intval($config['params']['rows']) <= 0) {
            $config['params']['rows'] = 50;
        }
        else {
            $config['params']['rows'] = intval($config['params']['rows']); 
        }
        
        $this->paginationParams['start'] = $config['params']['rows'];
        
        $config['params']['fq'] = isset($config['params']['item_type']) && $config['params']['item_type'] == 'info' ? 'project' : 'dataset';
        
        
        parent::__construct($this->apiId, $config);
    }
        
}

