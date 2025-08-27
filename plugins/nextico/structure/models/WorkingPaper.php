<?php namespace Nextico\Structure\Models;

use Config;
use Nextico\Structure\Models\ItemBase;

/**
 * Model
 */
class WorkingPaper extends ItemBase
{
    use \October\Rain\Database\Traits\Validation;
    
    /**
     * The type of item as defined in Config::get('nextico.structure::item_types')
     * @var type 
     */
    public $type = 6;
    
    /**
     * @var array Validation rules - these are the rules that apply to all models 
     */
    public $rules = [
        'title' => 'required',
        'parent' => 'required',        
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
        'publisher_name' => 'required',
        'publisher_url' => 'url_regex',
        'doi' => 'doi',
        'url' => 'url_regex',
    ];
    
    public $customMessages = [
        'parent.required' => 'Please select a WP Series',
        'parent_data_title.required' => 'The WP Series name is required',
        'publisher.required' => 'Please select a publisher',
        'publisher_name.required' => 'The publisher name is required',
    ];
    
    
}
