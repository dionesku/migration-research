<?php namespace Nextico\Structure\Models;

use Model;

/**
 * Model
 */
class TaxonomyConfig extends Model
{
    use \October\Rain\Database\Traits\Validation;
    

    /**
     * @var string The database table used by the model.
     */
    public $table = 'nextico_structure_taxonomy_config';

    /**
     * @var array Validation rules
     */
    public $rules = [
    ];
    
    public $fillable = [
        'user_id', 
        'taxonomy_id', 
        'hash', 
        'config_data', 
        'advanced_search_query',
    ];
    
    public $jsonable = [
        'config_data'
    ];
    
    /**
     * Many to one relations 
     * 
     * @var array Relations
     */
    public $belongsTo = [
        'taxonomy' => [
            'Nextico\Structure\Models\Taxonomy', 
        ],
        'user' => [
            'RainLab\User\Models\User', 
        ],
    ];
}
