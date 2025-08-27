<?php namespace Nextico\Elasticsearch\Classes;

use Config;
use Elasticsearch\ClientBuilder;
use Elasticsearch\Common\Exceptions\Missing404Exception;
use October\Rain\Exception\ApplicationException;

/**
 * Generic ES class for handling items management in relation to ElasticSearch 
 * 
 * @package Nextico
 * @subpackage ElasticSearch
 * 
 */
class EsItems {
    
    /** 
     * Elasticsearch instance 
     * @var type 
     */
    public $esClient; 
    
    public $indexName;
    public $type;
    
    /**
     * Store the singleton instance of this class 
     * @var type 
     */
    protected static $instance;
    
    /**
     * Constructor 
     * @param type $indexName
     * @param type $type
     * @throws ApplicationException
     */
    public function __construct($indexName, $type) {
        
        // connect to the ES engine 
        $this->esClient = ClientBuilder::create()->setHosts(Config::get('elasticsearch.db.hosts'))->build();

        // check if we have a connection available 
        if($this->esClient->ping()) {
            $this->firstOrCreateIndex($indexName);
        }
        else {
            throw new ApplicationException('Please start the ElasticSearch engine!');
        }

        $this->indexName = $indexName;
        $this->type = $type;
        
    }
    
    /**
     * Create a new instance of this singleton.
     */
    final public static function instance($indexName = 'items', $type = 'item')
    {       
        return isset(static::$instance) && static::$instance->indexName == $indexName && static::$instance->type == $type   
            ? static::$instance
            : static::$instance = new static($indexName, $type);
    }

    public static function getClient() 
    {
        return ClientBuilder::create()->setHosts(Config::get('elasticsearch.db.hosts'))->build();
    }
    
    /**
     * Call this to bypass an error about the index being blocked for writing 
     * basically force writing permissions 
     * 
     * @param string $indexName
     */
    public function enableWriting($indexName = null) {
        
        if(empty($indexName)) {
            $indexName = $this->indexName;
        }
        
        $params = [
            'index' => $indexName,
            'body' => [
                'settings' => [
                    'index' => [
                        'blocks' => [
                            'read_only_allow_delete' => false
                        ],
                    ]
                    
                ]
            ]
        ];

        $response = $this->esClient->indices()->putSettings($params);

    }
    
    public function search($searchParams) {
        return $this->esClient->search($searchParams);
    }
    
    /**
     * Check if an index exists and if not, try to create it 
     * 
     * @param type $indexName
     * @return array response from ES with the index info
     */
    public function firstOrCreateIndex($indexName) {

        // if the index doesn't exist
        if(!$response = $this->checkEsIndexExists($indexName)) {
            $params = [
                'index' => $indexName,
                'body' => [
                    'mappings' => json_decode(file_get_contents(base_path('plugins/nextico/elasticsearch/classes/item-mappings.json')), true),
                ],
            ];
            // Create the index
            $response = $this->esClient->indices()->create($params);
        }
        $this->enableWriting($indexName);
        return $response;
        
    }
    
    public function checkEsIndexExists($indexName = null) {
        
        $response = false;
        $indexName = $indexName ? $indexName : $this->indexName;
        
        // We test to see if the index exists 
        $params = [
            'index' => $indexName, 
            'client' => [ 
                'ignore' => 404 
            ], // ignore errors
        ];
        
        $response = $this->esClient->indices()->get($params);

        if(array_get($response, 'error')) {
            return false;
        }
        return $response;
    }
    
    public function truncateEsIndex($indexName = null) {
        
        $indexName = $indexName ? $indexName : $this->indexName;
        
        // delete the index if it exists
        if($this->checkEsIndexExists($indexName)) {
            $params = [
                'index' => $indexName,
            ];
            $response = $this->esClient->indices()->delete($params);
        }
        // create the index back 
        $this->firstOrCreateIndex($indexName);
    }
    
    public function prepareItemForES($item = null, $includeBody = true) {
        
        $data = [];
        if(empty($item)) {
            throw new ApplicationException('EsItems requires an $item instance!');
        }
        if(!is_array($item)) {
            $item = $item->toArray();
        }
        
        if(!empty($item)) {
            $data['id'] = $item['id'];
            $data['index'] = $this->indexName;
            $data['type'] = $this->type;
            if($includeBody) {
                $data['body'] = $item;
            }
            
        }
        return $data;
    }
    
    public function createItemInES($item = null) {

        $data = $this->prepareItemForES($item);
        if(!empty($data)) {
            return $this->esClient->create($data);
        }
    }
    
    public function updateItemInES($item = null) {
        
        $data = $this->prepareItemForES($item);
        
        if(!empty($data)) {
            
            $params = array_intersect_key($data, array_flip(['id', 'index', 'type']));
            
            try {
                $esItem = $this->esClient->get($params); 
                
                $data['body'] = [
                    'doc' => $data['body'],
                ];

                return $this->esClient->update($data);
                
            } catch (Missing404Exception $ex) {
                return $this->createItemInES($item);
            }

        }
        
    }
    
    public function deleteItemFromES($item, $softDelete = true) {
        
        $data = $this->prepareItemForES($item, false);
        if(!empty($data)) {
            try { 
                return $this->esClient->delete($data);
            } catch (Missing404Exception $ex) {

            } catch (Exception $ex) {

            }
            
        }
        
    }
    
    
}