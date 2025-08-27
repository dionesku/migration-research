<?php namespace Nextico\Structure\Models;

use Config;
use Nextico\Structure\Models\ItemBase;

/**
 * Model
 */
class JournalArticle extends ItemBase
{
    use \October\Rain\Database\Traits\Validation;
    
    /**
     * The type of item as defined in Config::get('nextico.structure::item_types')
     * @var type 
     */
    public $type = 2;
    
    /**
     * @var array Validation rules - these are the rules that apply to all models 
     */
    public $rules = [
        'title' => 'required',
        'parent' => 'required',        
        'issue' => 'required', 
        'volume' => 'required', 
        'page_numbers' => 'required',
        'year' => 'required|date_format:Y',
        //'publisher' => 'required',
        'doi' => 'doi',
        'issn' => 'issn',
        'url' => 'url_regex',
        
    ];

    /**
     * @var array Validation rules for the front-end form
     */
    public $frontendRules = [
        'title' => 'required',
        'parent_data_title' => 'required',
        'issue' => 'required', 
        'volume' => 'required', 
        'page_numbers' => 'required',
        'year' => 'required|date_format:Y',
        //'publisher_name' => 'required',
        'publisher_url' => 'url_regex',
        'doi' => 'doi',
        'issn' => 'issn',
        'url' => 'url_regex',
    ];
    
    public $customMessages = [
        'parent.required' => 'Please select a Journal',
        'parent_data_title.required' => 'The Journal name is required',
        'publisher.required' => 'Please select a publisher',
        'publisher_name.required' => 'The publisher name is required',
    ];

    
}
