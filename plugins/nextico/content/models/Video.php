<?php namespace Nextico\Content\Models;

use Model;
use Backend\Facades\BackendAuth;

/**
 * Model
 */
class Video extends Model
{
    use \October\Rain\Database\Traits\Validation;
    use \October\Rain\Database\Traits\Sortable;
    use \October\Rain\Database\Traits\SimpleTree;
    use \October\Rain\Database\Traits\SoftDelete;

    protected $dates = ['deleted_at'];


    /**
     * @var string The database table used by the model.
     */
    public $table = 'nextico_content_videos';

    /**
     * @var array Validation rules
     */
    public $rules = [
        'title' => 'required',
        'video' => 'required',
        'category_id' => 'required',
    ];

    public function beforeSave() 
    {
        $this->user_id = BackendAuth::getUser()->id;
    }

    public static function getCategoryIdOptions() 
    {
        return [
            1 => 'Tutorials',
        ];
    }

    public function getEmbedUrlAttribute() 
    {
        if(preg_match('#youtu\.be/([\w-]+)#', $this->video, $matches)) {
            $code = $matches[1];
            $embedUrl = 'https://www.youtube.com/embed/' . $code;
        }
        else {
            $embedUrl = str_replace('watch?v=', 'embed/', $this->video);
        }
        return $embedUrl;
    }

}
