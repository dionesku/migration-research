<?php namespace Nextico\Structure\Models;

use Model;
use Nextico\Structure\Classes\Utils;

/**
 * Model
 */
class Keyword extends Model
{
    use \October\Rain\Database\Traits\Validation;
    
    /**
     * Array of fields that are allowed in mass assignment 
     * 
     * @var array 
     */
    protected $fillable = [
        'title', 
        'source_type',
        'created_ip', 
        'updated_ip',
    ];


    /**
     * @var array Validation rules
     */
    public $rules = [
    ];

    /**
     * @var string The database table used by the model.
     */
    public $table = 'nextico_structure_keywords';
    
    /**
     * Many to many relation with taxonomies 
     * 
     * @var type 
     */
    public $belongsToMany = [
        'entities' => [
            'Nextico\Structure\Models\Entity', 
            'table' => 'nextico_structure_entity_keyword', 
        ],
        'items' => [
            'Nextico\Structure\Models\ItemBase', 
            'table' => 'nextico_structure_item_keyword', 
        ],
        'taxonomies' => [
            'Nextico\Structure\Models\Taxonomy', 
            'table' => 'nextico_structure_keyword_taxonomy', 
        ],
        'experts' => [
            'Nextico\Structure\Models\Expert', 
            'table' => 'nextico_structure_expert_keyword', 
        ],
    ];
    
    public function beforeSave() 
    {    
        // if it's a create action 
        if(!$this->id) {
            $this->created_ip = Utils::getEncryptedRequestIP();   
        }
        $this->updated_ip = Utils::getEncryptedRequestIP();   
    }
}
