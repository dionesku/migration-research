<?php namespace Nextico\Resoma\Models;

use Model;
use System\Models\File;

/**
 * Model
 */
class Publication extends Model
{
    use \October\Rain\Database\Traits\Validation;
    use \October\Rain\Database\Traits\Sortable;
    use \October\Rain\Database\Traits\SoftDelete;

    protected $dates = ['deleted_at'];


    /**
     * @var string The database table used by the model.
     */
    public $table = 'nextico_resoma_publications';

    /**
     * @var array Validation rules
     */
    public $rules = [
    ];

    // define the attachment relation 
    public $attachOne = [
        'attachment' => File::class,
    ];

    public $belongsTo = [
        'topic' => '\Nextico\Resoma\Models\Topic',
    ];
}
