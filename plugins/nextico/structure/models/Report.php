<?php namespace Nextico\Structure\Models;

use Config;
use Nextico\Structure\Models\ItemBase;

/**
 * Model
 */
class Report extends ItemBase
{
    use \October\Rain\Database\Traits\Validation;
    
    /**
     * The type of item as defined in Config::get('nextico.structure::item_types')
     * @var type 
     */
    public $type = 8;
    
    /**
     * @var array Validation rules - these are the rules that apply to all models 
     */
    public $rules = [
        'title' => 'required',
        'parent' => 'required',
        'publisher' => 'required',
        'year' => 'required|date_format:Y',
        'issn' => 'issn',
        'doi' => 'doi',
        'url' => 'url_regex',
    ];

    /**
     * @var array Validation rules for the front-end form
     */
    public $frontendRules = [
        'title' => 'required',
        'publisher_name' => 'required',
        'publisher_url' => 'url_regex',
        'year' => 'required|date_format:Y',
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
    ];
        
    public $customMessages = [
        'parent.required' => 'Please select a Report Series',
        'parent_data_title.required' => 'Please input the Report Series title',
        'publisher_name.required' => 'The publisher name is required',
        'publisher.required' => 'Please select a Publisher',
    ];
    
    
}
