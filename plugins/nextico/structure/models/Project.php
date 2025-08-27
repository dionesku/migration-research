<?php namespace Nextico\Structure\Models;

use Config;
use Nextico\Structure\Models\ItemBase;

/**
 * Model
 */
class Project extends ItemBase
{
    use \October\Rain\Database\Traits\Validation;
    
    /**
     * The type of item as defined in Config::get('nextico.structure::item_types')
     * @var type 
     */
    public $type = 9;
    
    /**
     * @var array Validation rules - these are the rules that apply to all models 
     */
    public $rules = [
        'title' => 'required',
        'publisher' => 'required',
        'year' => 'required|date_format:Y',
        'url' => 'url_regex',
    ];

    /**
     * @var array Validation rules for the front-end form
     */
    public $frontendRules = [
        'title' => 'required',
        'publisher_name' => 'required',
        'year' => 'required|date_format:Y',
        'funding_organisation_name' => 'required',
        'url' => 'url_regex',
    ];
    
    /**
     * Set a specific set of fields that are allowed for mass assignment 
     * when the model is saved from the child 
     * when we submit the front form and only have the title and original title for this model
     * @var type 
     */
    public $childFillable = [
        
    ];
    
    public $customMessages = [
        'publisher_name.required' => 'Main investigator name is required',
    ];
    
    
    /**
     * Set the End Year in the correct format 
     *
     * @param  string  $value
     * @return string
     */
    public function setEndYearAttribute($value)
    {
        if(empty($value)) {
            $this->attributes['end_year'] = null;
        }
        else {
            $this->attributes['end_year'] = $value;
        }
    }
    

}
