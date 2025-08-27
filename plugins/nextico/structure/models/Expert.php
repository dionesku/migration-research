<?php namespace Nextico\Structure\Models;

use Auth;
use Model;
use System\Models\File;

/**
 * Model
 */
class Expert extends Model
{
    use \October\Rain\Database\Traits\Validation;
    
    protected $fillable = [
        "user_id",
        "first_name",
        "middle_name",
        "last_name",
        "city",
        "country",
        "current_employer",
        "function",
        "discipline",
        "biography",
        "projects",
        "url",
        "keywords",
        "imiscoe_url",
        "imiscoe_id",
        'meta_data',
        'expert',
        'public',
        'accept_email_contact', 
        'accept_feature_on_other_platforms',
    ];

    protected $purgeable = [
        'full_name',
        'topics',
        'avatar_url', 
        'avatar_url_square',
    ];

    protected $jsonable = [
        'meta_data',
    ];

    /**
     * @var string The database table used by the model.
     */
    public $table = 'nextico_structure_experts';

    /**
     * @var array Validation rules
     */
    public $rules = [
        'first_name' => 'required', 
        'last_name' => 'required',
        'avatar.*' => 'image|max:5000|dimensions:min_width=100,min_height=100'
    ];

    // define the avatar relation 
    public $attachOne = [
        'avatar' => File::class
    ];

    public $belongsTo = [
        'user' => 'RainLab\User\Models\User'
    ];


    /**
     * Many to many relation with taxonomies 
     * @var type 
     */
    public $belongsToMany = [
        
        'taxonomies' => [
            'Nextico\Structure\Models\Taxonomy', 
            'table' => 'nextico_structure_expert_taxonomy', 
            'key'      => 'expert_id',
            'otherKey' => 'taxonomy_id'
        ],

        'items' => [
            'Nextico\Structure\Models\ItemBase',
            'table' => 'nextico_structure_item_user',
            'parentKey' => 'user_id',
            'key' => 'user_id',
            'otherKey' => 'item_id',
        ],
    ];

    public function afterFetch() 
    {
        $firstName = trim($this->first_name);
        $middleName = trim($this->middle_name);
        $lastName = trim($this->last_name);

        if(!empty($middleName)) {
            $this->full_name = $firstName . ' ' . $middleName . ' ' . $lastName;
        }
        else {
            $this->full_name = $firstName . ' ' . $lastName;
        }
        

        $url = $this->url;
        if(!empty($url) && !preg_match('#^https?://#i', $url)) {
            $this->url = 'http://' . $url;
        }

        $metaData = $this->meta_data;
        if(isset($metaData['orcid']) && !empty($metaData['orcid']) && stripos($metaData['orcid'], 'http') === false) {
            $metaData['orcid'] = 'https://orcid.org/' . $metaData['orcid'];
        }
        if(isset($metaData['linkedin']) && !empty($metaData['linkedin']) && stripos($metaData['linkedin'], 'http') === false) {
            $metaData['linkedin'] = 'https://www.linkedin.com/in/' . $metaData['linkedin'] . '/';
        }
        if(isset($metaData['twitter']) && !empty($metaData['twitter']) && stripos($metaData['twitter'], 'http') === false) {
            $metaData['twitter'] = 'https://twitter.com/' . $metaData['twitter'];
        }
        if(isset($metaData['research_gate']) && !empty($metaData['research_gate']) && stripos($metaData['research_gate'], 'http') === false) {
            $metaData['research_gate'] = 'https://www.researchgate.net/profile/' . $metaData['research_gate'];
        }

        if(isset($metaData['roles']) && !empty($metaData['roles'])) {
            $roles = $metaData['roles'];
            foreach($roles as $k => $v) {
                $v['organisation'] = trim($v['organisation']);
                if(empty($v['organisation'])) {
                    unset($metaData['roles'][$k]);
                }
            }
        }

        $this->meta_data = $metaData;

    }

    public function beforeSave() 
    {
        unset($this->full_name);

        if(empty($this->imiscoe_id)) {
            $this->imiscoe_id = null;
        }

        $metaData = $this->meta_data;

        // extract the ORCID ID from pottential url 
        $orcid = (isset($metaData['orcid'])) ? $metaData['orcid'] : null;
        if($orcid) {
            preg_match('#[\d]{4}-[\d]{4}-[\d]{4}-[\d]{4}#', $orcid, $matches);
            if(isset($matches[0])) {
                $metaData['orcid'] = $matches[0];
            }
        }

        $linkedin = (isset($metaData['linkedin'])) ? $metaData['linkedin'] : null;
        if($linkedin) {
            $metaData['linkedin'] = trim(preg_replace('#https?://(www\.|)linkedin\.com/in/#', '', $linkedin), '/');
        }

        $twitter = (isset($metaData['twitter'])) ? $metaData['twitter'] : null;
        if($twitter) {
            $metaData['twitter'] = trim(preg_replace('#https?://(www\.|)twitter\.com/#', '', $twitter), '/');
        }

        $research_gate = (isset($metaData['research_gate'])) ? $metaData['research_gate'] : null;
        if($research_gate) {
            $metaData['research_gate'] = trim(preg_replace('#https?://(www\.|)researchgate\.net/profile/#', '', $research_gate), '/');
        }

        $this->meta_data = $metaData;
    }

    /**
     * Get the country associated with the latest role 
     */
    public function getCurrentCountryAttribute() 
    {
        $country = '';
        $roles = array_get($this->meta_data, 'roles');
        if(!empty($roles)) {
            $country = array_get(last($roles), 'country', '');
        }
        return $country;
    }

    public function getProfileUrlAttribute() 
    {
        return url('/experts/' . str_slug($this->full_name) . '/' . $this->id);
        // return url('/experts', ['id' => $this->id]);
    }

    public function getAvatarUrlAttribute() 
    {
        return !empty($this->avatar) ? $this->avatar->path : null;
    }

    public function getAvatarUrlSquareAttribute() 
    {
        return !empty($this->avatar) ? $this->avatar->getThumb(300, 300, ["mode" => "crop"]) : null;
    }

    public function scopeIsExpert($query)  
    {
        return $query->where('expert', 1);
    }

    public function scopePublic($query)  
    {
        // the profile has a user associated and is published 
        return $query->where('public', 1);
    }
    public function scopeLocal($query)  
    {
        // the profile has a user associated and is published 
        return $query->has('user');
        // return $query->where('user_id', '>', 0);
    }

    public function scopeCurrentUser($query) 
    {
        $user = Auth::getUser();

        if(!empty($user)) {
            return $query->where('user_id', $user->id);
        }
    }

    public function scopeAlphabetical($query)  
    {
        return $query->orderBy('first_name', 'asc')->orderBy('last_name', 'asc');
    }

    public function scopeFirstNameAsc($query)  
    {
        return $query->orderBy('first_name', 'asc')->orderBy('last_name', 'asc');
    }
    public function scopeFirstNameDesc($query)  
    {
        return $query->orderBy('first_name', 'desc')->orderBy('last_name', 'desc');
    }

    public function scopeLastNameAsc($query)  
    {
        return $query->orderBy('last_name', 'asc')->orderBy('first_name', 'asc');
    }
    public function scopeLastNameDesc($query)  
    {
        return $query->orderBy('last_name', 'desc')->orderBy('first_name', 'desc');
    }
    /**
     * Read the stored ORCID authentication full data array returned by ORCID API, if one was set 
     */
    public function getOrcidAuthDataAttribute() 
    {
        $orcidAuthData = array_get($this->meta_data, 'orcid_auth_data', null);

        return $orcidAuthData;
    }

    /**
     * Read the ORCID authenticated ID, if it's set 
     */
    public function getOrcidAuthIdAttribute() 
    {
        $orcidAuthData = $this->orcidAuthData;
        $orcidAuthId = array_get($orcidAuthData, 'orcid', null);

        return $orcidAuthId;
    }

    /**
     * Read the stored ORCID authentication token, if one was set 
     */
    public function getOrcidAuthTokenAttribute() 
    {
        $orcidAuthData = $this->orcidAuthData;
        $orcidAuthToken = array_get($orcidAuthData, 'access_token', null);

        return $orcidAuthToken;
    }

    /**
     * Read the stored ORCID record data 
     */
    public function getOrcidRecordAttribute() 
    {
        $orcidRecord = array_get($this->meta_data, 'orcid_record', null);
        if(!empty($orcidRecord)) {
            $orcidRecord = json_decode($orcidRecord, true);
        }

        return $orcidRecord;
    }

    /**
     * Write the ORCID authentication data array, returned by the ORCID API, to expert meta_data  
     * 
     * @param string $value authentication data obtain after the ORCID API authentication 
     */
    public function setOrcidAuthDataAttribute($value) 
    {
        $metaData = $this->meta_data;
        $metaData['orcid_auth_data'] = $value;
        $this->meta_data = $metaData;
    }

    /**
     * Write the ORCID authenticated ID to expert meta_data  
     * 
     * @param string $value the ORCID iD obtained after the API authentication
     */
    public function setOrcidAuthIdAttribute($value) 
    {
        $orcidAuthData = $this->orcidAuthData;
        $orcidAuthData['orcid'] = $value;
        $this->orcidAuthData = $orcidAuthData;
    }

    /**
     * Write the ORCID authentication token to expert meta_data  
     * 
     * @param string $value authentication string obtain after the ORCID API authentication 
     */
    public function setOrcidAuthTokenAttribute($value) 
    {
        $orcidAuthData = $this->orcidAuthData;
        $orcidAuthData['access_token'] = $value;
        $this->orcidAuthData = $orcidAuthData;
    }

    /**
     * Write the ORCID record data to expert meta_data  
     * 
     * @param string $value json encoded array with the ORCID record data 
     */
    public function setOrcidRecordAttribute($value) 
    {
        $metaData = $this->meta_data;

        if(is_string($value)) {
            $value = json_decode($value, true);
        }

        $metaData['orcid_record'] = $value;
        $this->meta_data = $metaData;
    }

    public static function getRoleOrganisationTypeOptions() 
    {
        return [
            1 => 'University', 
            2 => 'Research Institute', 
            3 => 'Governmental Organisation', 
            4 => 'Non-governmental Organisation', 
            5 => 'Other', 
        ];
    }
}
