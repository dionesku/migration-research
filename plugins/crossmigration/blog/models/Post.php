<?php namespace Crossmigration\Blog\Models;

use Model;

/**
 * Model
 */
class Post extends Model
{
    use \October\Rain\Database\Traits\Validation;
    
    /*
     * Disable timestamps by default.
     * Remove this line if timestamps are defined in the database table.
     */
    public $timestamps = true;


    /**
     * @var string The database table used by the model.
     */
    public $table = 'crossmigration_blog_posts';

    /**
     * @var array Validation rules
     */
    public $rules = [
        'title' => 'required', 
        'body' => 'required',
    ];

    public $attachOne = [
        'main_image' => 'System\Models\File'
    ];

    public function getTypeOptions() 
    {
        return [
            1 => 'News & Updates', 
            2 => 'Interviews', 
            3 => 'Food for thought', 
            4 => 'Calls for collaboration', 
            5 => 'Other', 
        ];
    }

    public function getTypeNameAttribute() 
    {
        $options = $this->getTypeOptions();
        if(isset($options[$this->type])) {
            return $options[$this->type];
        }
        return 'Other';
    }
}
