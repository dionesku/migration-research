<?php namespace Nextico\Crawler\Models;

use DB;
use Model;
use Nextico\Structure\Models\ItemBase as ItemBaseModel;

/**
 * Model
 */
class Source extends Model
{
    use \October\Rain\Database\Traits\Validation;

    protected $dates = ['deleted_at'];

    /**
     * @var array Validation rules
     */
    public $rules = [
        'title'     => 'required', 
        'list_url'  => 'required',
    ];

    public $fillable = [
        'title',
        'list_url',
        'list_crawl_pattern', 
        'child_list_crawl_pattern',
        'child_list_crawler_id', 
        'params', 
        'cron_active',
        'number_of_items',
        'items_parent_id',
    ];
    
    public $jsonable = [
        'params',
        'params_child', 
    ];
    
    /**
     * @var string The database table used by the model.
     */
    public $table = 'nextico_crawler_sources';

    protected function beforeSave() 
    {
        // fix the value of null integer before trying to save 
        if(empty($this->child_list_crawler_id)) {
            $this->child_list_crawler_id = null;
        }
        if(empty($this->items_type_id)) {
            $this->items_type_id = null;
        }
        if(empty($this->items_parent_id)) {
            $this->items_parent_id = null;
        }
        parent::beforeSave();
    }

    public function getItemsTypeIdOptions() 
    {
        $types = ItemBaseModel::getTypes();
        return $types->pluck('name', 'id');
    }

    public function getItemsParentIdOptions() 
    {

        $parentOptions = [];

        if($this->items_type_id) {
            $itemsType = ItemBaseModel::getTypeById($this->items_type_id);
            if($itemsType['parentTypeId']) {
                $parentOptions = Db::table('nextico_structure_items')->where('type', $itemsType['parentTypeId'])->select('id', 'title')->get()->pluck('title', 'id')->toArray();
            }
        }

        return $parentOptions;
    }

    public function getChildListCrawlerIdOptions() 
    {
        if($this->list_url) {
            $baseDomain = parse_url($this->list_url, PHP_URL_HOST);
            $options = self::where('list_url', 'like', '%' . $baseDomain . '%')->get();
        }
        else {
            $options = self::get();
        }
        $options = $options->pluck('title', 'id')->toArray();

        return $options;
    }

}
