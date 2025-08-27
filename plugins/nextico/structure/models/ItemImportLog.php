<?php namespace Nextico\Structure\Models;

use Model;

/**
 * Model
 */
class ItemImportLog extends Model
{
    use \October\Rain\Database\Traits\Validation;
    

    /**
     * @var string The database table used by the model.
     */
    public $table = 'nextico_structure_items_import_log';

    public $fillable = [
        'item_id',
        'source',
        'title', 
        'doi',
        'wos_id',
    ];

    /**
     * @var array Validation rules
     */
    public $rules = [
    ];
}
