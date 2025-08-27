<?php namespace Nextico\Content\Models;

use Model;
use System\Models\File;

/**
 * Model
 */
class Item extends Model
{
    use \October\Rain\Database\Traits\Validation;
    use \October\Rain\Database\Traits\SoftDelete;


    public $fillable = [
        'user_id', 
        'type', 
        'title',
        'description', 
        'authors', 
    ];
    protected $dates = ['deleted_at'];


    /**
     * @var string The database table used by the model.
     */
    public $table = 'nextico_content_items';

    /**
     * @var array Validation rules
     */
    public $rules = [
        'attachment.*' => 'file|max:50000'
    ];

    // define the attachment relation 
    public $attachOne = [
        'attachment' => File::class
    ];

    /**
     * Constructor to initialise all item types with the correct type and other attributes 
     */
    public function __construct(array $attributes = [])
    {

        // assign the type of the current item 
        $attributes['type'] = $this->type;
        
        parent::__construct($attributes);
        
    }
    
    /**
     * Implement default filter for each item type so we only list the corresponding items 
     * on their dedicated pages 
     * @param type $excludeDeleted
     * @return type
     */
    public function newQuery($excludeDeleted = true) {

        if($this->type) {
            return parent::newQuery($excludeDeleted)
                ->where('type', '=', $this->type);
        }
        return parent::newQuery($excludeDeleted);
    }
}
