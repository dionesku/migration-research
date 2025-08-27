<?php namespace Nextico\Structure\Models;

use Config;
use Model;
use Nextico\Structure\Classes\Utils;
use Illuminate\Support\Facades\DB;

/**
 * Model
 */
class Entity extends Model
{
    use \October\Rain\Database\Traits\Validation;
    use \October\Rain\Database\Traits\Purgeable;
    
    public $fillable = [
        'type', 
        'first_name', 
        'last_name',
        'organisation_name',
        'url',
        'tax',
        'entity_role',
        'city', 
        'country', 
        'organisation_region',
        'organisation_scheme',
        'source_entity_id',
        'source_type',
        'created_ip', 
        'updated_ip',
        'meta_data', 
    ];

    public $jsonable = [
        'meta_data', 
    ];
    
    /**
     * @var array List of attributes to purge.
     */
    protected $purgeable = [
       'entity_role',
    ];
    
    /**
     * @var array Validation rules
     */
    public $rules = [
        'type'              => 'in:1,2',
        // 'first_name'        => 'required_if:type,1', 
        // 'last_name'         => 'required_if:type,1', 
        // 'organisation_name' => 'required_if:type,2', 
        'url'               => 'url_regex',
    ];
    
    /**
     * Custom validation messages
     * @var array 
     */
    public $customMessages = [
        'first_name.required_if'  => ':attribute is required',
        'last_name.required_if'  => ':attribute is required',
        'organisation_name.required_if'  => ':attribute is required',
    ];

    /**
     * @var string The database table used by the model.
     */
    public $table = 'nextico_structure_entities';
    
    public $attachOne = [
        'cv' => 'System\Models\File',
    ];
    
    /**
     * Many to many relation with taxonomies 
     * @var type 
     */
    public $belongsToMany = [
        'items' => [
            'Nextico\Structure\Models\ItemBase', 
            'table' => 'nextico_structure_entity_item', 
            'pivot' => ['entity_id', 'entity_role'],
            'timestamps' => false,
        ],
        'keywords' => [
            'Nextico\Structure\Models\Keyword', 
            'table' => 'nextico_structure_entity_keyword', 
        ], 
        'taxonomies' => [
            'Nextico\Structure\Models\Taxonomy', 
            'table' => 'nextico_structure_entity_taxonomy', 
        ],
    ];
    
    /**
     * Get the options array for the Type dropdown field
     * 
     * @return array
     */
    public function getQualificationOptions() {
        
        $options = Config::get('nextico.structure::entity_qualifications');
        return $options;
        
    }
    
    /**
     * Set the qualification attribute to null if empty 
     * to avoid MySql error complaining the integer field cannot be empty 
     *
     * @param  string  $value
     * @return string
     */
    public function setQualificationAttribute($value)
    {
        if(empty($value)) {
            $this->attributes['Qualification'] = null;
        }
        else {
            $this->attributes['Qualification'] = $value;
        }
    }
    
    /**
     * Get the options array for the Type dropdown field
     * 
     * @return array
     */
    public function getTypeOptions() {
        
        $options = Config::get('nextico.structure::entity_types');
        return $options;
        
    }
    
    public static function getEntityRoleOptions() 
    {
        return Config::get('nextico.structure::items_entities_roles');   
    }
    
    public static function getEntityRoleName($roleId) {
        $entityRoles = self::getEntityRoleOptions();
        if(isset($entityRoles[$roleId])) {
            return $entityRoles[$roleId];
        }
        return '';
    }
    
    /**
     * Preprocess the item before validating 
     */
    public function beforeValidate() {
        
        unset($this->tax);

    }
    
    public function beforeSave() 
    {    
        // if it's a create action 
        if(!$this->id) {
            $this->created_ip = Utils::getEncryptedRequestIP();   
        }
        $this->updated_ip = Utils::getEncryptedRequestIP();   
    }
    
    public function getDisplayNameAttribute() 
    {
        if($this->type == 2) {
            return ucwords(mb_strtolower($this->organisation_name));
        }
        else {
            return mb_convert_case($this->first_name . ' ' . $this->last_name, MB_CASE_TITLE);
        }
    }

    public function getEntityIconAttribute() 
    {
        if($this->type == 2) {
            return 'icon-briefcase';
        }
        else {
            return 'icon-user';
        }
    }
    
    public static function getAuthorOptions($excludeIds = []) 
    {

        $rawSelect = 'id, IF(type=1, CONCAT_WS(" ", first_name, last_name), organisation_name) AS author_name';
        $query = self::select(Db::raw($rawSelect));
        $query->orderBy('author_name', 'ASC');
        
        // exclude already selected options 
        if(!empty($excludeIds)) {
            $query->whereNotIn('id', $excludeIds);
        }

        // temporary limit, till we implement a different author selector 
        // TODO: replace the selector with recordfinder or something more optimised
        $query->limit(20);
        $query->offset(30);
        
        $options = $query->get()->pluck('author_name', 'id');

        return $options;
        
    }
    
    /**
     * Scope a query to only include persons.
     */
    public function scopePersons($query)
    {
        // only organisations, sorted ASC by name
        return $query->where('type', 1)->orderBy('first_name', 'ASC')->orderBy('last_name', 'ASC');
    }
    
    /**
     * Scope a query to only include organisations and sort ASC by name.
     */
    public function scopeOrganisations($query)
    {
        // only organisations, sorted ASC by name
        return $query->where('type', 2)->orderBy('organisation_name', 'ASC');
    }
}
