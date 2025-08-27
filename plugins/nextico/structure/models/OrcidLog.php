<?php namespace Nextico\Structure\Models;

use Auth;
use Model;

/**
 * Model
 */
class OrcidLog extends Model
{
    use \October\Rain\Database\Traits\Validation;
    
    protected $fillable = [
        "user_id",
        "operation",
        "data",
    ];

    protected $jsonable = [
        'data',
    ];

    /**
     * @var string The database table used by the model.
     */
    public $table = 'nextico_structure_orcid_log';

    /**
     * @var array Validation rules
     */
    public $rules = [];

    public $belongsTo = [
        'user' => 'RainLab\User\Models\User'
    ];
}
