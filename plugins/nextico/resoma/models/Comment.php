<?php namespace Nextico\Resoma\Models;

use Model;

/**
 * Model
 */
class Comment extends Model
{
    use \October\Rain\Database\Traits\Validation;
    
    use \October\Rain\Database\Traits\SoftDelete;

    protected $dates = ['deleted_at'];


    /**
     * @var string The database table used by the model.
     */
    public $table = 'nextico_resoma_comments';

    /**
     * @var array Validation rules
     */
    public $rules = [
    ];

	public $belongsTo = [
		'discussion' => ['\Nextico\Resoma\Models\Discussion', 'default' => true],
		'user' => ['RainLab\User\Models\User', 'default' => true],
	];
}
