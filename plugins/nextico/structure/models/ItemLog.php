<?php namespace Nextico\Structure\Models;

use Model;

/**
 * Model
 */
class ItemLog extends Model
{
    use \October\Rain\Database\Traits\Validation;
    
    protected $fillable = [
        'item_id', 
        'user_id', 
        'backend_user_id', 
        'item_data',
        'type_id',
    ];

    protected $jsonable = [
        'item_data',
    ];

    /**
     * @var string The database table used by the model.
     */
    public $table = 'nextico_structure_items_log';

    /**
     * @var array Validation rules
     */
    public $rules = [
    ];
}
