<?php namespace Nextico\Resoma\Models;

use Model;

/**
 * Model
 */
class Topic extends Model
{
    use \October\Rain\Database\Traits\Validation;
    
    use \October\Rain\Database\Traits\SoftDelete;

    protected $dates = ['deleted_at'];


    /**
     * @var string The database table used by the model.
     */
    public $table = 'nextico_resoma_topics';

    /**
     * @var array Validation rules
     */
    public $rules = [
    ];

    public $belongsTo = [
        'category' => 'Nextico\Resoma\Models\Category',
        'discussion' => 'Nextico\Resoma\Models\Discussion',
        'taxonomy' => 'Nextico\Structure\Models\Taxonomy',
    ];

    public $hasMany = [
        'publications' => '\Nextico\Resoma\Models\Publication',
    ];

    public function beforeSave() 
    {
        if(stripos($this->search_query, '?') !== false) {
            $urlParts = explode('?', $this->search_query);
            $this->search_query = array_pop($urlParts);
        }
    }
}
