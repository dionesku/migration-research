<?php namespace Nextico\Structure\Models;

use Config;
use Nextico\Structure\Models\ItemBase;

/**
 * Model
 */
class DataSet extends ItemBase
{
    use \October\Rain\Database\Traits\Validation;
    
    /**
     * The type of item as defined in Config::get('nextico.structure::item_types')
     * @var type 
     */
    public $type = 10;
    
    /**
     * @var array Validation rules - these are the rules that apply to all models 
     */
    public $rules = [
        'title' => 'required',
        'publisher' => 'required',
        'year' => 'date_format:Y',
        'url' => 'url_regex',
    ];

    /**
     * @var array Validation rules for the front-end form
     */
    public $frontendRules = [
        'title' => 'required',
        'publisher_name' => 'required',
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
    ];
    
    public $customMessages = [
        'publisher.required' => 'Please select an Organisation',
        'publisher_name.required' => 'The publisher name is required',
    ];
    
    /**
     * Get the options for the Frequency selectors 
     * @return type
     */
    public function getFrequencyOptions() {
        return Config::get('nextico.structure::frequency_options');
    }
    
    /**
     * Set the Frequency in the correct format 
     *
     * @param  string  $value
     * @return string
     */
    public function setFrequencyAttribute($value)
    {
        if(empty($value)) {
            $this->attributes['frequency'] = null;
        }
        else {
            $this->attributes['frequency'] = $value;
        }
    }
    
    /**
     * Get the options for the Status selectors 
     * @return type
     */
    public function getStatusOptions() {
        return Config::get('nextico.structure::status_options');
    }
    
    /**
     * Set the Frequency in the correct format 
     *
     * @param  string  $value
     * @return string
     */
    public function setStatusAttribute($value)
    {
        if(empty($value)) {
            $this->attributes['status'] = null;
        }
        else {
            $this->attributes['status'] = $value;
        }
    }
    
    

}
