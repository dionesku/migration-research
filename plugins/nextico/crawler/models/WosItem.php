<?php namespace Nextico\Crawler\Models;

use Model;

/**
 * Model
 */
class WosItem extends Model
{
    use \October\Rain\Database\Traits\Validation;
    

    /**
     * @var string The database table used by the model.
     */
    public $table = 'nextico_crawler_wos_items';

    /**
     * @var array Validation rules
     */
    public $rules = [
        'title' => 'required', 
        'wos_id' => 'required',
    ];

    public $fillable = [
        'title', 
        'abstract',
        'wos_id', 
        'doi', 
        'crawler_ids',
        'type', 
        'original_type', 
        'publisher_name',
        'parent_title',
        'meta_data',
        'raw_xml',
        'raw_json',
    ];

    public $jsonable = [
        'crawler_ids',
        'meta_data',
    ];

    protected function getMetaDataStringAttribute($value) 
    {
        $data = $this->meta_data;
        unset($data['wos_id']);
        unset($data['title']);
        unset($data['doi']);
        unset($data['abstract']);

        return json_encode($data, JSON_PRETTY_PRINT);
    }

}
