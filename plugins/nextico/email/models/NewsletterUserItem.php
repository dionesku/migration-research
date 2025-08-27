<?php namespace Nextico\Email\Models;

use Model;

/**
 * Model
 */
class NewsletterUserItem extends Model
{
    use \October\Rain\Database\Traits\Validation;
    

    /**
     * @var string The database table used by the model.
     */
    public $table = 'nextico_email_newsletter_user_items';

    /**
     * @var array Validation rules
     */
    public $rules = [
    ];
}
