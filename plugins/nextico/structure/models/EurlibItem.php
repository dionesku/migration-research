<?php namespace Nextico\Structure\Models;

use Model;

/**
 * Model
 */
class EurlibItem extends Model
{
    use \October\Rain\Database\Traits\Validation;
    
    protected $fillable = [
        'wos_id',
        'doi', 
        'abstract', 
        'meta_data', 
        'citations_count',
        'raw_xml',
        'raw_json',
    ];

    /**
     * @var string The database table used by the model.
     */
    public $table = 'nextico_structure_eurlib_items';

    /**
     * @var array Validation rules
     */
    public $rules = [
    ];
}
