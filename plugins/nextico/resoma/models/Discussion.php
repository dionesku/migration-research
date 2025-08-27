<?php namespace Nextico\Resoma\Models;

use Model;

/**
 * Model
 */
class Discussion extends Model
{
    use \October\Rain\Database\Traits\Validation;
    
    use \October\Rain\Database\Traits\SoftDelete;

    protected $dates = ['deleted_at'];


    /**
     * @var string The database table used by the model.
     */
    public $table = 'nextico_resoma_discussions';

    /**
     * @var array Validation rules
     */
    public $rules = [
    	'title' => 'required|min:5',
	    'description' => 'required|min:20'
    ];

    public $belongsTo = [
        'topic' => ['\Nextico\Resoma\Models\Topic', 'default' => true],
        'user' => ['RainLab\User\Models\User', 'default' => true],
    ];

	public $hasMany = [
		'comments' => 'Nextico\Resoma\Models\Comment',
		'participatingUsers' => 'Nextico\Resoma\Models\DiscussionUser'
	];
}
