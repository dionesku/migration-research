<?php namespace Nextico\Structure\Models;

use Config;
use Nextico\Structure\Models\ItemBase;

/**
 * Model
 */
class WpSeries extends ItemBase
{
    use \October\Rain\Database\Traits\Validation;
    
    /**
     * The type of item as defined in Config::get('nextico.structure::item_types')
     * @var type 
     */
    public $type = 5;
    
    /**
     * @var array Validation rules - these are the rules that apply to all models 
     */
    public $rules = [
        'title' => 'required',
        'publisher' => 'required',
    ];

    /**
     * @var array Validation rules for the front-end form
     */
    public $frontendRules = [
        'title' => 'required',
        'publisher_name' => 'required',
        'publisher_url' => 'url_regex',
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
    ];
    
    public $customMessages = [
        'publisher_name.required' => 'The publisher name is required',
    ];


}
