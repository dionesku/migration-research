<?php namespace Nextico\Crawler\Models;

use Config;
use Model;
use Elasticsearch\ClientBuilder;
use Elasticsearch\Common\Exceptions\Missing404Exception;

/**
 * Model
 */
class ItemIndexData extends Model
{
    use \October\Rain\Database\Traits\Validation;
    
    //use \October\Rain\Database\Traits\SoftDelete;

    protected $dates = ['crawled_at', 'parsed_at'];

    /**
     * @var array Mass fillable fields
     */
    protected $fillable = [
        'item_doi', 
        'item_original_url', 
        'html_raw', 
        'html_clean',
        'text_raw',
        'text_clean',
        'extracted_data', 
        'extracted_abstract',
        'parsed_at',
        
    ];
    
    /**
     * @var array fields that contain json data
     */
    protected $jsonable = [
        'doi_api_data',
        'extracted_data', 
    ];
    
    /**
     * @var array Validation rules
     */
    public $rules = [
    ];
    
    /** 
     * Elasticsearch instance 
     * @var type 
     */
    public $esClient; 
    
    /**
     * Default elasticsearch index 
     * @var type 
     */
    public $esIndex = 'items';
    
    /**
     * One to one relations 
     * @var type 
     */
    public $hasMany = [
        'items' => [
            'Nextico\Structure\Models\ItemBase',
            'key' => 'doi', 
            'other_key' => 'item_doi',
        ],
    ];

    /**
     * @var string The database table used by the model.
     */
    public $table = 'nextico_structure_items_index_data';
    
    public function __construct()
    {
        
        $this->esClient = ClientBuilder::create()->setHosts(Config::get('elasticsearch.db.hosts'))->build();
        
        parent::__construct();
    }
    
}
