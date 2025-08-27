<?php namespace Nextico\Crawler\Models;

use Model;

/**
 * Model
 */
class Taxonomy extends Model
{
    use \October\Rain\Database\Traits\Validation;

    protected $dates = ['deleted_at'];
    
    /**
     * @var array Mass fillable fields
     */
    protected $fillable = [
        'title', 
        'keywords', 
    ];

    /**
     * @var array Validation rules
     */
    public $rules = [
    ];
    
    /**
     * @var string The database table used by the model.
     */
    public $table = 'nextico_crawler_taxonomies';
    
    /**
     * Many to many relation with keywords 
     * @var type 
     */
    public $belongsToMany = [
        'keywords' => [
            'Nextico\Crawler\Models\Keyword', 
            'table' => 'nextico_crawler_keyword_taxonomy', 
        ]
    ];
    
    public function beforeSave() {
        if(empty($this->parent_id)) {
            $this->parent_id = 0;
        }
    }
    
    /**
     * Get the list of taxonomies to use as parent
     * 
     * @return array array of id => title 
     */
    public function getParentIdOptions() {
        
        $taxonomies = [];
        $result = self::select('id', 'parent_id', 'title')->get();
        foreach($result as $row) {
            $taxonomies[$row->id] = $row->title;
        }
        return $taxonomies;       
    }
}
