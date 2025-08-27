<?php namespace Nextico\Structure\Models;

use Model;
use October\Rain\Database\Pivot;

/**
 * This model connects users to items witin the CLAIM ITEM functionality 
 */
class ItemUser extends Pivot
{
    use \October\Rain\Database\Traits\Validation;
    
    /**
     * @var array Validation rules
     */
    public $rules = [];
    
    protected $fillable = [
        'item_id', 
        'user_id', 
        'created_at',
        'updated_at', 
    ];

    /**
     * @var string The database table used by the model.
     */
    public $table = 'nextico_structure_item_user';
        
}
