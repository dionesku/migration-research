<?php namespace Nextico\Structure\Models;

use Config;
use Nextico\Structure\Models\ItemBase;
use Illuminate\Database\Eloquent\Builder;

/**
 * Model
 */
class BookSeries extends ItemBase
{
    use \October\Rain\Database\Traits\Validation;
    
    /**
     * The type of item as defined in Config::get('nextico.structure::item_types')
     * @var type 
     */
    public $type = 12;
    
    public static $itemType = 12;
    
    /**
     * @var array Validation rules - these are the rules that apply to all models 
     */
    public $rules = [
        'title' => 'required',
        'doi' => 'doi',
        'url' => 'url_regex',
    ];

    /**
     * @var array Validation rules for the front-end form
     */
    public $frontendRules = [];
    
    /**
     * Set a specific set of fields that are allowed for mass assignment 
     * when the model is saved from the child 
     * eg. when we submit the front form and only have the title and original title for this model
     * @var type 
     */
    public $childFillable = [
        'title', 
        'original_title',
        'publisher',
        'isbn', 
        'eisbn',
        'doi',
    ];
    
        
    /**
     * The "booting" method of the model.
     *
     * @return void
     */
    protected static function boot()
    {
        parent::boot();

        // use this to set a global default scope 
        // in this case, all queries for BookSeries will use this filter 
        // commented out from here since using another solution 
        // implemented in ItemBase->newQuery() 
        //static::addGlobalScope('type', function (Builder $builder) {
        //    $builder->where('type', '=', self::$itemType);
        //});
    }
    
}
