<?php namespace Nextico\Structure\Models;

use Config;
use Nextico\Structure\Models\ItemBase;

/**
 * Model
 */
class PolicyBrief extends ItemBase
{
    use \October\Rain\Database\Traits\Validation;
    
    /**
     * The type of item as defined in Config::get('nextico.structure::item_types')
     * @var type 
     */
    public $type = 14;
    
    /**
     * @var array Validation rules - these are the rules that apply to all models 
     */
    public $rules = [
        'title' => 'required',
        'year' => 'date_format:Y',
        'url' => 'url_regex',
        'item_number' => 'alpha_dash',
        
    ];

    /**
     * @var array Validation rules for the front-end form
     */
    public $frontendRules = [
        'title' => 'required',
        'year' => 'date_format:Y',
        'url' => 'url_regex',
        'item_number' => 'alpha_dash',
    ];
    
    public $customMessages = [
        
    ];

    
}
