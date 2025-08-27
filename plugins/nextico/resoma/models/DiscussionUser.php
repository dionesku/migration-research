<?php namespace Nextico\Resoma\Models;

use Model;

/**
 * Model
 */
class DiscussionUser extends Model {
	use \October\Rain\Database\Traits\Validation;


	/**
	 * @var string The database table used by the model.
	 */
	public $table = 'nextico_resoma_discussion_user';

	/**
	 * @var array Validation rules
	 */
	public $rules = [
	];

	public $belongsTo = [
		'discussion' => [ '\Nextico\Resoma\Models\Discussion', 'default' => TRUE ],
		'user'       => [ 'RainLab\User\Models\User', 'default' => TRUE ],
	];
}
