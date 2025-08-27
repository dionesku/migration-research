<?php namespace Nextico\Crawler\Models;

use Model;
use Backend\Facades\BackendAuth;
use RainLab\User\Facades\Auth;

/**
 * Model
 */
class DoiFile extends Model
{
    use \October\Rain\Database\Traits\Validation;
    
    use \October\Rain\Database\Traits\SoftDelete;

    protected $dates = ['deleted_at'];


    /**
     * @var string The database table used by the model.
     */
    public $table = 'nextico_crawler_doi_files';

    /**
     * @var array Validation rules
     */
    public $rules = [
        // 'doisFile' => 'required', 
    ];

    public $guarded = [];

    public $jsonable = [
        'import_log',
    ];

    // attach the file to import
    public $attachOne = [
        'doisFile' => 'System\Models\File',
    ];

    public $hasMany = [
        'doiFilesItems' => [
            \Nextico\Crawler\Models\DoiFileItem::class,
            'table'    => 'nextico_crawler_doi_files_items',
            'key'      => 'id',
            'otherKey' => 'doi_file_id',
        ],
    ];

    public $belongsTo = [
        'frontendUser' => [
            \RainLab\User\Models\User::class,
            'key'      => 'front_user_id',
        ],
        'backendUser' => [
            \Backend\Models\User::class,
            'key'      => 'backend_user_id',
        ],
    ];

    public function beforeSave() 
    {

        // if this is the create step, save the actual frontend or backend user id 
        if(empty($this->id)) {
            if(Auth::check()) {
                $this->front_user_id = Auth::getUser()->id;
            }
            elseif(BackendAuth::check()) {
                $this->backend_user_id = BackendAuth::getUser()->id;
            }
        }
    }

    public function getImportLogAttribute($value) 
    {
        // make sure we return an array if the field is empty 
        if(empty($value)) {
            $value = [];
        }
        return $value;
    }

    public function setImportLogAttribute($value) 
    {
        $importLog = $this->import_log;
        $importLog[] = $value;
        $this->attributes['import_log'] = json_encode($importLog, JSON_PRETTY_PRINT);
    }
}
