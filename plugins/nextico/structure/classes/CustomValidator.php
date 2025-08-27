<?php namespace Nextico\Structure\Classes;

use Illuminate\Validation\Validator;
use Illuminate\Contracts\Translation\Translator;

class CustomValidator extends Validator
{

    public $customMessages = [
        'url_regex' => ':attribute is not valid',
        'issn'      => 'ISSN code is not valid', 
        'doi'      => 'DOI code is not valid', 
    ];
    
    /**
     * Create a new Validator instance.
     *
     * @param  \Illuminate\Contracts\Translation\Translator  $translator
     * @param  array  $data
     * @param  array  $rules
     * @param  array  $messages
     * @param  array  $customAttributes
     * @return void
     */
    public function __construct(Translator $translator, array $data, array $rules,
                                array $messages = [], array $customAttributes = [])
    {
        
        $messages = array_merge($this->customMessages, $messages);
        
        parent::__construct($translator, $data, $rules, $messages, $customAttributes);
    }
    
    /**
     * Custom regex validation method for urls 
     * 
     * @param string $attribute name of the attribute being validated 
     * @param string $value value being checked against the rule 
     * @param array $parameters validation rule parameters, if any 
     * @return bool 
     */
    public function validateUrlRegex($attribute, $value, $parameters)
    {
        
        if(empty($value)) {
            return true;
        }

        // taken from https://mathiasbynens.be/demo/url-regex @diegoperini 
        $pattern = '_^(?:(?:https?|ftp)://)(?:\S+(?::\S*)?@)?(?:(?!10(?:\.\d{1,3}){3})(?!127(?:\.\d{1,3}){3})(?!169\.254(?:\.\d{1,3}){2})(?!192\.168(?:\.\d{1,3}){2})(?!172\.(?:1[6-9]|2\d|3[0-1])(?:\.\d{1,3}){2})(?:[1-9]\d?|1\d\d|2[01]\d|22[0-3])(?:\.(?:1?\d{1,2}|2[0-4]\d|25[0-5])){2}(?:\.(?:[1-9]\d?|1\d\d|2[0-4]\d|25[0-4]))|(?:(?:[a-z\x{00a1}-\x{ffff}0-9]+-?)*[a-z\x{00a1}-\x{ffff}0-9]+)(?:\.(?:[a-z\x{00a1}-\x{ffff}0-9]+-?)*[a-z\x{00a1}-\x{ffff}0-9]+)*(?:\.(?:[a-z\x{00a1}-\x{ffff}]{2,})))(?::\d{2,5})?(?:/[^\s]*)?$_iuS';
        
        return preg_match($pattern, $value);

    }
    
    /**
     * Custom validation rule for DOI codes 
     * 
     * @param string $attribute name of the attribute being validated 
     * @param string $value value being checked against the rule 
     * @param array $parameters validation rule parameters, if any 
     * @return bool 
     */
    public function validateDoi($attribute, $value, $parameters)
    {
        
        if(empty($value)) {
            return true;
        }
        
        // taken from https://mathiasbynens.be/demo/url-regex @diegoperini 
        $pattern = '_^\b(10[.][0-9]{4,}(?:[.][0-9]+)*/(?:(?!["&\'<>])\S)+)\b$_';
        
        return preg_match($pattern, $value);

    }
    
    /**
     * Custom validation rule for ISSN codes 
     * 
     * @param string $attribute name of the attribute being validated 
     * @param string $value value being checked against the rule 
     * @param array $parameters validation rule parameters, if any 
     * @return bool 
     */
    public function validateIssn($attribute, $value, $parameters)
    {
        
        if(empty($value)) {
            return true;
        }
        
        // taken from https://mathiasbynens.be/demo/url-regex @diegoperini 
        $pattern = '/^\d{4}-?\d{3}[\dxX]$/';
        
        return preg_match($pattern, $value);

    }

}