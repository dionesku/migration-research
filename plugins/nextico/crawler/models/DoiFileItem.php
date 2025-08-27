<?php namespace Nextico\Crawler\Models;

use Model;

/**
 * Model
 */
class DoiFileItem extends Model
{
    use \October\Rain\Database\Traits\Validation;
    
    /*
     * Disable timestamps by default.
     * Remove this line if timestamps are defined in the database table.
     */
    public $timestamps = false;


    /**
     * @var string The database table used by the model.
     */
    public $table = 'nextico_crawler_doi_files_items';

    /**
     * @var array Validation rules
     */
    public $rules = [
    ];

    public $guarded = [];
}
