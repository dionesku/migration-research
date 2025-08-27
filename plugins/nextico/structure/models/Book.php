<?php namespace Nextico\Structure\Models;

use Config;
use Nextico\Structure\Models\ItemBase;
use Illuminate\Database\Eloquent\Builder;

/**
 * Model
 */
class Book extends ItemBase
{
    use \October\Rain\Database\Traits\Validation;
    
    /**
     * The type of item as defined in Config::get('nextico.structure::item_types')
     * @var type 
     */
    public $type = 3;
    
    public static $itemType = 3;
    
    /**
     * @var array Validation rules - these are the rules that apply to all models 
     */
    public $rules = [
        'book_type' => 'required', 
        'title' => 'required',
        'publisher' => 'required',
        'location' => 'required',
        'year' => 'required|date_format:Y',
        'doi' => 'doi',
        'url' => 'url_regex',
    ];

    /**
     * @var array Validation rules for the front-end form
     */
    public $frontendRules = [
        'book_type' => 'required', 
        'title' => 'required',
        'publisher_name' => 'required',
        'publisher_url' => 'url_regex',
        'location' => 'required',
        'year' => 'required|date_format:Y',
        'doi' => 'doi',
        'url' => 'url_regex',
    ];
    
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
    ];
    
    public $customMessages = [
        'publisher_name.required' => 'The publisher name is required',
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
        // in this case, all queries for Book will use this filter 
        // commented out from here since using another solution 
        // implemented in ItemBase->newQuery() 
        //static::addGlobalScope('type', function (Builder $builder) {
        //    $builder->where('type', '=', self::$itemType);
        //});
    }
    
    public function getBookTypeOptions() 
    {
        return Config::get('nextico.structure::book_types');   
    }
    
    public static function getBookTypeName($bookType) {
        $bookTypes = Config::get('nextico.structure::book_types'); 
        if(isset($bookTypes[$bookType])) {
            return $bookTypes[$bookType];
        }
        return '';
    }
    
    /**
     * Set the book_type in the correct format 
     *
     * @param  string  $value
     * @return string
     */
    public function setBookTypeAttribute($value)
    {
        if(empty($value)) {
            $this->attributes['book_type'] = null;
        }
        else {
            $this->attributes['book_type'] = $value;
        }
    }

}
