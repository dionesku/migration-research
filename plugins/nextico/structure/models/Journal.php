<?php namespace Nextico\Structure\Models;

use Config;
use Nextico\Structure\Models\ItemBase;

/**
 * Model
 */
class Journal extends ItemBase
{
    use \October\Rain\Database\Traits\Validation;
    
    /**
     * The type of item as defined in Config::get('nextico.structure::item_types')
     * @var type 
     */
    public $type = 1;
    
    /**
     * @var array Validation rules - these are the rules that apply to all models 
     */
    public $rules = [
        'title' => 'required',
        'location' => 'required',
        'year' => 'required|date_format:Y',
        'publisher' => 'required',
        'doi' => 'doi',
        'url' => 'url_regex',
    ];

    /**
     * @var array Validation rules for the front-end form
     */
    public $frontendRules = [
        'title' => 'required',
        'parent_data_title' => 'required',
        'page_numbers' => 'required',
        'location' => 'required',
        'year' => 'required|date_format:Y',
        'publisher_name' => 'required',
        'publisher_url' => 'url_regex',
        'url' => 'url_regex',
    ];
    
    /**
     * Set a specific set of fields that are allowed for mass assignment 
     * when the model is saved from the child 
     * eg. when we submit the front form and only have the title and original title for this model
     * @var type 
     */
    public $childFillable = [
        'id', 
        'title', 
        'original_title',
        'url',
        'language',
        'access_type',
        'publisher',
        'issn', 
        'eissn',
    ];
    
    public $customMessages = [
        'publisher_name.required' => 'The publisher name is required',
    ];


}
