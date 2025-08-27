<?php namespace Nextico\Crawler\Models;

use Model;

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
        'title'
    ];


    /**
     * @var array Validation rules
     */
    public $rules = [
    ];

    /**
     * @var string The database table used by the model.
     */
    public $table = 'nextico_crawler_keywords';
    
    /**
     * Many to many relation with taxonomies 
     * @var type 
     */
    public $belongsToMany = [
        'taxonomies' => [
            'Nextico\Crawler\Models\Taxonomy', 
            'table' => 'nextico_crawler_keyword_taxonomy', 
        ]
    ];
}
