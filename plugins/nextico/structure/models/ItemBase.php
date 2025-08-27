<?php

namespace Nextico\Structure\Models;

use Auth;
use BackendAuth;
use Config;
use DB;
use Exception;
use Flash;
use Input;
use Log;
use Model;
use Request;
use Illuminate\Support\Carbon;
use October\Rain\Database\Collection;
use Nextico\Structure\Classes\Utils;
use Nextico\Structure\Classes\Import;
use Nextico\Structure\Models\Book as BookModel;
use Nextico\Structure\Models\ItemLog as ItemLogModel;
use Nextico\Structure\Models\Keyword as KeywordModel;
use Nextico\Structure\Models\Taxonomy as TaxonomyModel;
use Nextico\Structure\Models\Entity as EntityModel;
use Nextico\Structure\Models\ItemImportLog as ItemImportLogModel;

use Validator;
use ValidationException;
use October\Rain\Exception\ApplicationException;


/**
 * Model
 */
class ItemBase extends Model
{
    use \October\Rain\Database\Traits\Validation;
    use \October\Rain\Database\Traits\Purgeable;
    use \October\Rain\Database\Traits\SoftDelete;

    /**
     * Required by softDelete functionality
     */
    protected $dates = ['deleted_at'];

    public $controllerName;

    /**
     * The accessors to append to the model's array form.
     * We use "controllerName" in controllers/itemsbase/config_list.yaml :: recordUrl
     * to link to specific controller for different models liste in the itemsbase list
     *
     * @var array
     */
    protected $appends = ['controllerName'];

    /**
     * @var array Validation rules - these are the rules that apply to all models
     */
    public $rules = [];

    public $fillable = [
        'type',
        'context',
        'book_type',
        'parent_id',
        'title',
        'original_title',
        'abstract',
        'original_abstract',
        'table_of_contents',
        'tax',

        'journal_name',
        'journal_url',

        'issue',
        'volume',
        'page_numbers',
        'location',
        'year',
        'end_year',

        'parent_data',
        'parent_data_title',
        'parent_data_original_title',

        'publisher_id',
        'publisher_name',
        'publisher_url',
        'publisher_city',
        'publisher_country',

        'funding_organisation_name',
        'funding_organisation_url',
        'funding_organisation_region',
        'funding_organisation_funding_scheme',

        'edition',
        'total_number_of_pages',
        'isbn',
        'lccn',
        'oclc',
        'issn',
        'eissn',
        'doi',
        'wos_id',
        'url',

        'item_number',

        'access_type',
        'language',
        'online_publication_date',

        'report_series',

        'frequency',
        'status',

        'authors_affilitations',

        'scopus_id',
        'scopus_pii',
        'scopus_publisher_id',
        'scopus_type',
        'scopus_subtype',
        'unpaywall_genre',
        'imported_data',

        'source_item_id',

        'dataset_id',
        'project_id',
        'project_acronym',

        'crawler_id',
        'html_crawler_id',
        'source_type',

        'created_ip',
        'updated_ip',

        'meta_data',
        'manual_submission',
        'layer_1',
    ];

    public $jsonable = [
        'meta_data',
    ];

    /**
     * @var array List of attributes to purge.
     */
    protected $purgeable = [
        'context',
        'tax',
        'topics',
        'journal_name',
        'journal_url',
        'publisher_name',
        'publisher_url',
        'publisher_city',
        'publisher_country',

        'authors',

        '_authors',

        'parent_data',

        'parent_data_title',
        'parent_data_original_title',
        'parent_data_original_url',

        'report_series',

        'main_investigator_city',
        'main_investigator_country',
        'funding_organisation_name',
        'funding_organisation_url',
        'funding_organisation_region',
        'funding_organisation_funding_scheme',
        'funding_scheme',
    ];

    /**
     * @var string The database table used by the model.
     */
    public $table = 'nextico_structure_items';

    /**
     * Many to many relation with taxonomies
     * @var type
     */
    public $belongsToMany = [
        'taxonomies' => [
            'Nextico\Structure\Models\Taxonomy',
            'table' => 'nextico_structure_item_taxonomy',
            'key'      => 'item_id',
            'otherKey' => 'taxonomy_id'
        ],
        'keywords' => [
            'Nextico\Structure\Models\Keyword',
            'table' => 'nextico_structure_item_keyword',
            'key'      => 'item_id',
            'otherKey' => 'keyword_id'
        ],
        'authors' => [
            'Nextico\Structure\Models\Entity',
            'table' => 'nextico_structure_entity_item',
            'key'      => 'item_id',
            'otherKey' => 'entity_id',
            'pivot' => ['entity_id', 'entity_role'],
            'timestamps' => false,
        ],
        // relation between items and expert profiles (user accounts)
        'users' => [
            'RainLab\User\Models\User',
            'table'    => 'nextico_structure_item_user',
            'pivotModel' => 'Nextico\Structure\Models\ItemUser',
            'key'      => 'item_id',
            'otherKey' => 'user_id',
            'timestamps' => true,
        ],
    ];

    /**
     * Many to many relation with taxonomies
     * @var type
     */
    public $belongsTo = [
        'publisher' => [
            'Nextico\Structure\Models\Entity',
        ],
        'funding_organisation' => [
            'Nextico\Structure\Models\Entity',
        ],
        'parent' => [
            'Nextico\Structure\Models\ItemBase',
        ],
        'itemIndexData' => [
            'Nextico\Crawler\Models\ItemIndexData',
            'key' => 'item_doi',
            'other_key' => 'doi',
        ],
    ];

    /**
     * Store items that passed layer 1 filtering
     * All the front queries will use this index
     * @var type
     */
    public $esItems;

    /**
     * Store ALL items, without any filtering
     * @var type
     */
    public $esItemsBulk;

    /**
     * Constructor to initialise all item types with the correct type and other attributes
     */
    public function __construct(array $attributes = [])
    {

        // assign the type of the current item
        $attributes['type'] = $this->type;

        parent::__construct($attributes);

        // get the esItems instance;
        // if the index doesn't exist, it will attempt to create it
        // will also throw an ApplicationException of the ES engine is stopped

        // $this->esItems = EsItems::instance('items', 'item');
        // $this->esItemsBulk = EsItems::instance('items_bulk', 'item');

    }

    /**
     * Implement default filter for each item type so we only list the corresponding items
     * on their dedicated pages
     * @param type $excludeDeleted
     * @return type
     */
    public function newQuery($excludeDeleted = true)
    {

        if ($this->type) {
            return parent::newQuery($excludeDeleted)
                ->where('type', '=', $this->type);
        }
        return parent::newQuery($excludeDeleted);
    }

    /**
     * Provides the slug attribute.
     */
    public function getControllerNameAttribute()
    {
        return strtolower($this->getTypes()->where('id', $this->type)->first()['dedicatedController']);
    }

    /**
     * Get the options array for the Type dropdown field
     *
     * @return array
     */
    public function getTypeOptions()
    {

        $types = self::getTypes();
        return $types->pluck('name', 'id');
    }

    /**
     * Get the array of types as a collection
     * and add some extra meta to them, like the slug
     * @return collection
     */
    public static function getTypes()
    {
        $types = new Collection(Config::get('nextico.structure::item_types'));
        $types = $types->map(function ($item, $key) {
            $item['slug'] = str_slug($item['name'], "-");
            return $item;
        });
        return $types;
    }

    public static function getTypeById($typeId)
    {

        $types = self::getTypes();
        if (isset($types[$typeId])) {
            return $types[$typeId];
        } else {
            throw new ApplicationException('Invalid Item Type');
        }
    }

    public function getTypeNameAttribute()
    {
        return self::getTypeById($this->type)['name'];
    }

    /**
     * Get the corresponding model for the given type
     * @param integer $typeId should match an id from Config::get('nextico.structure::item_types')
     */
    public static function getModelName($typeId)
    {

        $type = self::getTypeById($typeId);
        return $type['dedicatedModel'];
    }

    /**
     * Get the corresponding model for the given type
     * @param integer $typeId should match an id from Config::get('nextico.structure::item_types')
     */
    public static function getModelClass($typeId)
    {

        $modelName = self::getModelName($typeId);
        $modelClass = '\Nextico\Structure\Models\\' . $modelName;

        return $modelClass;
    }

    /**
     * Get the corresponding controller for the given type
     * @param integer $typeId should match an id from Config::get('nextico.structure::item_types')
     */
    public static function getControllerClass($typeId)
    {

        $type = self::getTypeById($typeId);
        $controllerClass = '\Nextico\Structure\Controllers\\' . $type['dedicatedController'];

        return $controllerClass;
    }

    /**
     * Get the collection of types that should be accessible on front
     * @return collection
     */
    public static function getTypesFrontend()
    {

        $types = self::getTypes()->filter(function ($item) {
            return $item['selectableOnFront'];
        });
        return $types;
    }

    public function getAccessTypeOptions()
    {
        return Config::get('nextico.structure::access_types');
    }

    public function getLanguageOptions()
    {
        return Config::get('nextico.structure::language_codes');
    }

    public function getAuthorOptions()
    {

        // model authors
        $authors = $this->authors()->pluck('entity_id');

        // remove the already selected authors
        $postAuthors = post('Item[_authors]');
        if (!empty($postAuthors)) {
            $postAuthors = array_pluck($postAuthors, 'entity_id');
        }

        $options = EntityModel::getAuthorOptions($postAuthors);
        return $options;
    }

    public function getAuthorRoleOptions()
    {
        return Config::get('nextico.structure::items_entities_roles');
    }

    /**
     * Generate the options for the parent field
     * @return type
     */
    public function getParentOptions()
    {
        $type = self::getTypeById($this->type);

        // disabled as very SLOW - build complete models for the parent with lots of queries and php processing
        // replaced with raw query below
        //$parentType = self::getTypeById($type['parentTypeId']);
        //$parentModelClass = '\Nextico\Structure\Models\\' . $parentType['dedicatedModel'];
        //$parentOptions = $parentModelClass::select('id', 'title')->get();

        $parentOptions = Db::table('nextico_structure_items')->where('type', $type['parentTypeId'])->select('id', 'title')->get()->pluck('title', 'id')->toArray();

        return $parentOptions;
    }

    public function scopeParentItems($query, $parentTypeId = null)
    {

        if (!empty($parentTypeId)) {
            $query->where('type', $parentTypeId);
        }
        return $query;
    }

    /**
     * Set the online publication date in the correct format
     *
     * @param  string  $value
     * @return string
     */
    public function getOnlinePublicationDateAttribute($value)
    {
        if (!empty($value)) {
            $dt = Carbon::parse($value);
            return $dt->format('d.m.Y');
        }
    }

    /**
     * Set the current item type to be stored in db
     *
     * @param  string  $value
     * @return string
     */
    public function setTypeAttribute($value)
    {
        $this->attributes['type'] = $this->type;
    }

    /**
     * Set the online publication date in the correct format
     *
     * @param  string  $value
     * @return string
     */
    public function setOnlinePublicationDateAttribute($value)
    {
        if (!empty($value)) {
            try {
                $this->attributes['online_publication_date'] = Carbon::parse($value);
            } catch (\Exception $e) {
                throw new ValidationException(['online_publication_date' => 'Online Publication Date is invalid']);
            }
        } else {
            $this->attributes['online_publication_date'] = null;
        }
    }

    /**
     * Set the total_number_of_pages in the correct format
     *
     * @param  string  $value
     * @return string
     */
    public function setTotalNumberOfPagesAttribute($value)
    {
        if (empty($value)) {
            $this->attributes['total_number_of_pages'] = null;
        } else {
            $this->attributes['total_number_of_pages'] = $value;
        }
    }

    /**
     * Set the Year in the correct format
     *
     * @param  string  $value
     * @return string
     */
    public function setYearAttribute($value)
    {
        if (empty($value)) {
            $this->attributes['year'] = null;
        } else {
            $this->attributes['year'] = intval($value);
        }
    }
    /**
     * Set the Year in the correct format
     *
     * @param  string  $value
     * @return string
     */
    public function setEndYearAttribute($value)
    {
        if (empty($value)) {
            $this->attributes['end_year'] = null;
        } else {
            $this->attributes['end_year'] = intval($value);
        }
    }

    /**
     * Set the online publication date in the correct format
     *
     * @param  string  $value
     * @return string
     */
    public function setAccessTypeAttribute($value)
    {
        if (empty($value)) {
            $this->attributes['access_type'] = null;
        } else {
            $this->attributes['access_type'] = $value;
        }
    }

    /**
     * Populate the _authors pseudofield so that it's available in the edit form for the repeater field
     */
    public function afterFetchDisabled()
    {
        // prepare the authors data

        /**
            this ads 1 query like this for each item listed

            select `nextico_structure_entities`.*, `nextico_structure_entity_item`.`item_id` as `pivot_item_id`, `nextico_structure_entity_item`.`entity_id` as `pivot_entity_id`, `nextico_structure_entity_item`.`entity_role` as `pivot_entity_role` from `nextico_structure_entities` inner join `nextico_structure_entity_item` on `nextico_structure_entities`.`id` = `nextico_structure_entity_item`.`entity_id` where `nextico_structure_entity_item`.`item_id` = '219281'

            @TODO: Find a better way of getting the item authors
        /**/

        $authors = $this->authors;
        $_authors = [];

        foreach ($authors as $author) {

            $_authors[] = [
                'entity_id' => $author->pivot->entity_id,
                'entity_role' => $author->pivot->entity_role,
            ];
        }

        $this->_authors = $_authors;
    }


    public function processAfterSave($context = 'frontend')
    {
        // get the current frontend user, if any
        $user = Auth::getUser();

        // get the current backend user, if any
        $backendUser = BackendAuth::getUser();

        $itemLogData = [
            'item_id' => $this->id,
            'user_id' => !empty($user) ? $user->id : 0,
            'backend_user_id' => !empty($backendUser) ? $backendUser->id : 0,
            'item_data' => $this->toArray(),
            'type_id' => $this->type,
        ];

        $itemLogData['item_data']['taxonomies'] = $this->taxonomies->toArray();
        $itemLogData['item_data']['keywords'] = $this->keywords->toArray();
        if (!empty($this->publisher)) {
            $itemLogData['item_data']['publisher'] = $this->publisher->toArray();
        }

        if ($this->type == 2) {
            //dd($itemLogData);
        }

        ItemLogModel::create($itemLogData);

        if ($context !== 'import') {
            Import::bulkUpdateItemsES([$this->id]);
        }
    }

    public static function processItemLayer1(&$item)
    {

        if (!is_array($item)) {
            $item->toArray();
        }
        $layer1Keywords = Utils::getLayer1Keywords();
        $layer1MatchFields = Utils::getLayer1MatchFields();

        $layer_1 = 0;
        $matched = [];

        // manually add non wildcard keywords
        $layer1Keywords['aggsWildcards'] = array_merge($layer1Keywords['aggsWildcards'], [
            'race',
            'racial',
            'THB'
        ]);

        // keywords
        foreach ($layer1Keywords['aggsWildcards'] as $k => $originalKwd) {


            $kwd = str_replace('*', '.*?', trim($originalKwd));
            $kwd = '\b' . $kwd . '\b';
            foreach ($layer1MatchFields as $matchField) {
                if (isset($item[$matchField]) && preg_match('#' . $kwd . '#im', $item[$matchField])) {
                    $layer_1 = 1;
                    $matched[] = $originalKwd;
                    break;
                }
            }
            $layer1Keywords['aggsWildcards'][$k] = $kwd;
            if ($layer_1) {
                break;
            }
        }

        // key phrases
        foreach ($layer1Keywords['aggsPhrasePrefixes'] as $k => $originalKwd) {
            $kwd = str_replace('*', '.*?', trim($originalKwd));
            $kwd = preg_replace('#\s+#im', '\b[\s]+\b', $kwd);
            $kwd = '\b' . $kwd . '.*?\b';
            foreach ($layer1MatchFields as $matchField) {
                if (isset($item[$matchField]) && preg_match('#' . $kwd . '#im', $item[$matchField])) {
                    $layer_1 = 1;
                    $matched[] = $originalKwd;
                    break;
                }
            }
            $layer1Keywords['aggsPhrasePrefixes'][$k] = $kwd;
            if ($layer_1) {
                break;
            }
        }
        $item['layer_1_matches'] = $matched;
        $item['layer_1'] = $layer_1;
    }

    public function beforeDelete()
    {

        // delete the article from the elasticsearch db
        //$this->esItems->deleteItemFromES($this, true);
    }

    public function afterDelete()
    {
        // update the ES corresponding data to include the deleted_at information
        // similar to backend, this will prevent the frontend from showing these items
        Import::bulkUpdateItemsES([$this->id]);
    }

    public function beforeSave()
    {
        // if it's a create action
        if (!$this->id) {
            $this->created_ip = Utils::getEncryptedRequestIP();
        }
        $this->updated_ip = Utils::getEncryptedRequestIP();
    }

    public function filterFields($fields, $context = null)
    {
        if (in_array($context, ['create', 'update'])) {

            // remove the frontend classes when editing in the backend
            foreach ($fields as $k => $field) {
                $field->cssClass = '';
            }
        }
    }

    /**
     * Preprocess authors data into authors entities
     *
     * @param array $data the item data
     * @return array array of author entities to be synced with the item after saving
     */
    public static function preprocessAuthors($data, $context = 'frontend', $item = null)
    {
        $postAuthors = $data['authors']; // authors data from post()

        // validate authors
        // authors management
        $authorRoles = Config::get('nextico.structure::items_entities_roles');

        $insertAuthors = []; // author data to be inserted in the entities table

        if ($context == 'import') {
            foreach ($data['authors'] as $k => $v) {
                if (!empty($v)) {
                    $insertAuthors[$k] = $v;
                }
            }
        } else {
            foreach ($postAuthors as $postAuthorField => $postAuthorValues) {
                if (empty($postAuthorValues)) {
                    continue;
                }
                foreach ($postAuthorValues as $k => $v) {
                    $insertAuthors[$k][$postAuthorField] = $v;
                }
            }
        }

        foreach ($insertAuthors as $k => $v) {
            if (empty($v)) {
                throw new ValidationException(['authors_buttons' => 'Empty author data!']);
            }
            // set to 1 to denote "front form"
            $v['source_type'] = $item->source_type === null ? 1 : $item->source_type;

            $author = new EntityModel($v);
            if ($author->validate(null, $author->customMessages)) {
                if (!isset($v['entity_role'])) {
                    print_r($v);
                    throw new ApplicationException('entity_role not specified');
                }
                if (!isset($authorRoles[$v['entity_role']])) {
                    throw new ValidationException(['entity_role' => 'Please select author role']);
                }
                $insertAuthors[$k] = $author;
            }
        }

        return $insertAuthors;
    }

    /**
     * API for creating item models
     * mostly used for front form and external APIs integration
     *
     * @param string $modelClass name of the class for the item - eg. Book, JournalArticle etc.
     * @param string $context can be frontend, backend, import
     * @param array $data
     */
    public static function createItem($data, $context = 'frontend', $importer = '')
    {


        $itemTitle = array_get($data, 'title') ? array_get($data, 'title') : array_get($data, 'original_title');

        if (empty($data) || empty($itemTitle)) {
            return false;
        }

        try {
            $typeId = $data['type'];
            // use this to validate the typeId
            // if not valid, will throw an exception
            $type = self::getTypeById($typeId);

            $parentTypeId = $type['parentTypeId'];
            $parentType = $parentTypeId ? self::getTypeById($type['parentTypeId']) : null;

            // manually set the "context" pseudofield on the model so we can perform different validations based on this
            $data['context'] = 'frontend';

            $modelClass = self::getModelClass($typeId);

            if ($context == 'import') {
                
                if ($doi = array_get($data, 'doi')) {
                    $item = $modelClass::withTrashed()->firstOrNew(['doi' => $doi]);
                } elseif ($wosId = array_get($data, 'wos_id')) {
                    $item = $modelClass::withTrashed()->firstOrNew(['wos_id' => $wosId]);
                } elseif ($scopusId = array_get($data, 'scopus_id')) {
                    $item = $modelClass::withTrashed()->firstOrNew(['scopus_id' => $scopusId]);
                } elseif ($data['type'] == 9 && $project_id = array_get($data, 'project_id')) {
                    $item = $modelClass::withTrashed()->firstOrNew(['project_id' => $project_id]);
                } elseif ($data['type'] == 9 && $project_acronym = array_get($data, 'project_acronym')) {
                    $item = $modelClass::withTrashed()->firstOrNew(['project_acronym' => $project_acronym]);
                } elseif ($data['type'] == 10 && $dataset_id = array_get($data, 'dataset_id')) {
                    $item = $modelClass::withTrashed()->firstOrNew(['dataset_id' => $dataset_id]);
                }
                // journal
                elseif ($data['type'] == 1 && $issn = array_get($data, 'issn')) {
                    $item = $modelClass::withTrashed()->firstOrNew(['issn' => $issn]);
                } elseif ($data['type'] == 1 && $eissn = array_get($data, 'eissn')) {
                    $item = $modelClass::withTrashed()->firstOrNew(['eissn' => $eissn]);
                }
                // book
                elseif ($data['type'] == 3 && $isbn = array_get($data, 'isbn')) {
                    $item = $modelClass::withTrashed()->firstOrNew(['isbn' => $isbn]);
                } elseif ($data['type'] == 3 && $eisbn = array_get($data, 'eisbn')) {
                    $item = $modelClass::withTrashed()->firstOrNew(['eisbn' => $eisbn]);
                }
                // report
                elseif ($data['type'] == 8) {
                    if (array_get($data, 'title')) {
                        $item = $modelClass::withTrashed()->firstOrNew([
                            'url' => array_get($data, 'url'),
                            'type' => 8,
                            'title' => array_get($data, 'title')
                        ]);
                    } elseif (array_get($data, 'original_title')) {
                        $item = $modelClass::withTrashed()->firstOrNew([
                            'url' => array_get($data, 'url'),
                            'type' => 8,
                            'original_title' => array_get($data, 'original_title')
                        ]);
                    }
                } elseif ($url = array_get($data, 'url')) {
                    $item = $modelClass::withTrashed()->firstOrNew(['url' => $url]);
                } else {
                    $item = new $modelClass();
                }

                // skip existing items on import 
                // if ($item->id) {
                //     return $item;
                // }

                // if we are in import context and an items is deleted, un-delete it
                if ($item->id && $item->deleted_at) {
                    $item->deleted_at = null;
                }
            } else {
                if ($itemId = array_get($data, 'id')) {
                    $item = $modelClass::withTrashed()->firstOrNew(['id' => $itemId]);
                } else {
                    $item = new $modelClass();
                }
            }

            // for existing items, eliminate any empty fields from the data array
            // so we don't overwrite existing data with empty values
            if ($item->id) {
                foreach ($data as $k => $v) {
                    if (empty($v)) {
                        unset($data[$k]);
                    }
                }
            }

            $item->fill($data);

            // validate the item 
            if ($context == 'import' || $context == 'update') {
                $item->frontendRules = [];
            }
            $item->validate($item->frontendRules, $item->customMessages);

            // if this is a new item and we have authors data, process and save them
            $insertAuthors = [];
            if ($typeId != 7 && $typeId != 9 && $typeId != 13) {
                if (isset($data['authors']) && !empty($data['authors'])) {
                    $insertAuthors = self::preprocessAuthors($data, $context, $item);
                } else {
                    if ($context == 'import') {
                        //throw new ApplicationException('You need to add at least 1 author for item ' . $item->title  . '!');
                        Log::error('You need to add at least 1 author for item ' . $item->title  . '!');
                    } else {
                        throw new ValidationException(['authors_buttons' => 'You need to add at least 1 author!']);
                    }
                }
            }


            // prepare the publisher to be used by both item and potential parent
            $publisher = null;
            if (!empty($data['publisher_name'])) {

                // when we import items, we can use a unique identifier to detect if we have this publisher in the db already 
                if ($context == 'import' || $context == 'update') {
                    $publisher = EntityModel::firstOrNew(['organisation_name' => $data['publisher_name']]);
                } else {
                    $publisher = new EntityModel();
                }

                $publisher->fill([
                    'type' => 2,
                    'organisation_name' => array_get($data, 'publisher_name'),
                    'url' => array_get($data, 'publisher_url', null),
                    'city' => array_get($data, 'publisher_city', null),
                    'country' => array_get($data, 'publisher_country', null),
                    'source_type' => $item->source_type === null ? 1 : $item->source_type,
                ]);



                $publisher->validate();
            }

            // if this is a project item, we need to handle the funding organisation, same way as publisher
            $fundingOrganisation = null;
            if ($typeId == 9) {

                if (!empty($data['funding_organisation_name'])) {

                    $fundingOrganisationData = [
                        'type' => 2,
                        'organisation_name' => $data['funding_organisation_name'],
                        'url' => array_get($data, 'funding_organisation_url', null),
                        'organisation_region' => array_get($data, 'funding_organisation_region', null),
                        'organisation_scheme' => array_get($data, 'funding_organisation_funding_scheme', null),
                    ];

                    // if the 2 are the same, we can assume is the same organisation, so use the samel model
                    if ($data['funding_organisation_name'] == $publisher->organisation_name) {
                        $fundingOrganisation = $publisher;
                    } else {
                        $fundingOrganisation = new EntityModel();
                    }

                    $fundingOrganisation->fill($fundingOrganisationData);
                    $fundingOrganisation->validate();
                }
            }

            // get the topics and validate we have at least 1 of the main topics
            $topics = isset($data['topics']) ? $data['topics'] : [];
            $topicsOther = isset($data['topicsOther']) ? $data['topicsOther'] : [];

            if (empty($topics) && $context != 'import' && $context != 'update') {
                throw new ValidationException(['topics' => 'Please select at least 1 topic!']);
            }

            $topics = array_merge($topics, $topicsOther);

            //dd($topics);

            // get the keywords and make sure we have at least 1 keyword
            $postKeywords = isset($data['keywords']) ? (is_string($data['keywords']) ? explode(',', $data['keywords']) : $data['keywords']) : [];
            $validKeywords = [];
            foreach ($postKeywords as $k => $v) {
                $v = preg_replace('#[^\w\*-]+#i', ' ', $v);
                $v = trim($v);
                if (!empty($v)) {
                    $validKeywords[] = $v;
                }
            }
            if (empty($validKeywords) && $context != 'import' && $context != 'update') {
                throw new ValidationException(['keywords' => 'Please add at least 1 keyword or keywords expression!']);
            }

            $savedItem = Db::transaction(function () use ($item, $publisher, $fundingOrganisation, $insertAuthors, $data, $parentTypeId, $parentType, $context, $topics, $validKeywords) {

                if (isset($data['publisher_id']) && $data['publisher_id']) {
                    $item->publisher_id = $data['publisher_id'];
                } elseif (!empty($publisher)) {
                    try {
                        $publisher->save();
                        $item->publisher = $publisher;
                    } catch (Exception $ex) {
                        throw new ApplicationException($ex->getMessage());
                    }
                }

                // if we have a funding organisation, try to save it
                if (!empty($fundingOrganisation)) {
                    try {
                        $fundingOrganisation->save();
                        $item->funding_organisation = $fundingOrganisation;
                    } catch (Exception $ex) {
                        throw new ApplicationException($ex->getMessage());
                    }
                }

                // create parent items with the corresponding fields
                // we need to do this before validating the item,
                // in order for the $item->parent:required to pass validation
                if ($parentType) {

                    $parentModelClass = self::getModelClass($parentTypeId);
                    $parentData = [];
                    foreach ($data as $k => $v) {
                        if (strpos($k, 'parent_data_') !== false) {
                            $parentDataKey = str_replace('parent_data_', '', $k);
                            $parentData[$parentDataKey] = $v;
                        }
                    }

                    if ($item->parent_id) {
                        $parent = $parentModelClass::firstOrNew(['id' => $item->parent_id]);
                    } elseif ($context == 'import' && array_get($data, 'parent_data_source_item_id')) {
                        $parent = $parentModelClass::firstOrNew(['source_item_id' => array_get($data, 'parent_data_source_item_id')]);
                    }
                    // for Journal articles, if we have the ISSN, see if the parent (Journal) already exists and load it
                    elseif ($parentTypeId == 1 && array_get($data, 'issn')) {
                        $parent = $parentModelClass::firstOrNew(['issn' => array_get($data, 'issn')]);
                    } elseif ($parentTypeId == 1 && array_get($data, 'eissn')) {
                        $parent = $parentModelClass::firstOrNew(['eissn' => array_get($data, 'eissn')]);
                    }
                    // for Book chapters, if we have the ISBN or eISB, see if the parent (Book) already exists and load it
                    elseif (array_get($data, 'isbn')) {
                        $parent = $parentModelClass::firstOrNew(['isbn' => array_get($data, 'isbn')]);
                    } elseif ($parentTypeId == 3 && array_get($data, 'eisbn')) {
                        $parent = $parentModelClass::firstOrNew(['eisbn' => array_get($data, 'eisbn')]);
                    } else {
                        $parent = new $parentModelClass();
                    }

                    // if we have already a parent, or we have some data to fill in a new parent, proceed
                    // otherwise skip parent creation
                    if (!empty($parent->id) || !empty($parentData)) {

                        // assign current crawler id to the parrent as well
                        $parentData['crawler_id'] = $item->crawler_id;

                        try {
                            // disable the parent rules for this submit
                            // we perform the validation for the required fields from $item
                            $parent->rules = [];
                            // allow only some fields to be submitted, the ones we validated from the item
                            $parent->fillable = $parent->childFillable;
                            $parent->fillable[] = 'crawler_id';
                            $parent->fill($parentData);

                            $parent->access_type = $item->access_type;
                            $parent->language = $item->language;

                            // assign the publisher, if any
                            if (!empty($publisher)) {
                                $parent->publisher = $publisher;
                            }

                            // item created by frontend form
                            // importers set this to 0
                            $parent->source_type = $item->source_type === null ? 1 : $item->source_type;

                            $parent->save();
                            $item->parent = $parent->id;
                        } catch (Exception $ex) {
                            throw new ApplicationException($ex->getMessage());
                        }
                    }
                }

                // keywords management
                $keywords = [];
                foreach ($validKeywords as $keywordTitle) {
                    $keywordTitle = trim($keywordTitle);

                    if (!empty($keywordTitle)) {
                        $keyword = KeywordModel::firstOrNew(['title' => $keywordTitle]);
                        // if it's a new keyword, set the source type to 1 (front form)
                        if (!$keyword->id) {
                            $keyword->source_type = $item->source_type === null ? 1 : $item->source_type;
                            $keyword->save();
                        }
                        $keywords[] = $keyword->id;
                    }
                }

                $removeAuthors = collect([]); // store an array of authors that are already associated with the item, but are not included in the submitted array
                $updateAuthors = collect([]); // authors that are already in the db, but need to have their role updated
                $newAuthors = $insertAuthors; //authors that are in the submitted data and not in db already
                $authorsRolesToUpdate = []; // authors sync data with pivot data to be inserted in _entity_item pivot table

                if (!$item->id) {
                   // dump('NEW ITEM: ' . $item->doi);
                }

                // if the same item has been saved before, don't insert authors that already exist in the db
                if ($item->id) {

                    $currentAuthors = $item->authors->keyBy('id');

                    if (!empty($currentAuthors)) {

                        // remove authors that are no longer submitted
                        $removeAuthors = (new Collection($currentAuthors))->reject(function ($author) use ($insertAuthors) {
                            foreach ($insertAuthors as $insertAuthor) {
                                $insertAuthorNames = [$insertAuthor->first_name, $insertAuthor->last_name];
                                // if the first name and last name belong to one of the current authors, don't insert it
                                if (in_array($author->first_name, $insertAuthorNames) && in_array($author->last_name, $insertAuthorNames)) {
                                    return true;
                                }
                            }
                            return false;
                        });

                        // remove authors that are no longer submitted
                        $updateAuthors = (new Collection($currentAuthors))->filter(function (&$author) use ($insertAuthors) {
                            foreach ($insertAuthors as $insertAuthor) {
                                $insertAuthorNames = [$insertAuthor->first_name, $insertAuthor->last_name];
                                // if the first name and last name belong to one of the current authors, don't insert it
                                if (in_array($author->first_name, $insertAuthorNames) && in_array($author->last_name, $insertAuthorNames)) {
                                    $author->pivot->entity_role = $insertAuthor->entity_role;
                                    return true;
                                }
                            }
                            return false;
                        });

                        // keep only the authors that are not currently in the db
                        $newAuthors = (new Collection($insertAuthors))->reject(function ($author) use ($currentAuthors) {
                            foreach ($currentAuthors as $currentAuthor) {
                                $currentAuthorNames = [$currentAuthor->first_name, $currentAuthor->last_name];
                                // if the first name and last name belong to one of the current authors, don't insert it
                                if (in_array($author->first_name, $currentAuthorNames) && in_array($author->last_name, $currentAuthorNames)) {
                                    return true;
                                }
                            }
                            return false;
                        });
                    }
                }

                foreach ($updateAuthors as $author) {

                    // store the entity role since it will be purged after save()
                    $entity_role = $author['pivot']['entity_role'];

                    // store the author_id and entity_role for each author to be synced later with the item
                    $authorsRolesToUpdate[$author['id']] = [
                        'entity_role' => $entity_role,
                    ];
                }

                foreach ($newAuthors as $author) {

                    // store the entity role since it will be purged after save()
                    $entity_role = $author->entity_role;
                    $author->save();

                    // store the author_id and entity_role for each author to be synced later with the item
                    $authorsRolesToUpdate[$author->id] = [
                        'entity_role' => $entity_role,
                    ];
                }

                if ($context == 'import' || $context == 'update') {
                    $item->rules = [];
                }

                $item->title = preg_replace('#[\s\t\n\r]+#mi', ' ', $item->title);
                $item->original_title = preg_replace('#[\s\t\n\r]+#mi', ' ', $item->original_title);

                // item created by frontend form
                // importers set this to 0
                $item->source_type = $item->source_type === null ? 1 : $item->source_type;

                // if the item was manually submitted
                // we use this to force-keep these items in layer_1, no matter the Layer 1 keywords filter
                if ($context != 'import') {
                    $item->manual_submission = 1;
                }

                // dd($topics);

                if ($item->save()) {

                    // update/sync keywords
                    $item->keywords()->sync($keywords);

                    // remove authors no longer submitted
                    $item->authors()->detach($removeAuthors->pluck('id'));

                    $item->authors()->sync($authorsRolesToUpdate);

                    // update/sync taxonomies
                    $item->taxonomies()->sync($topics);

                    $item->processAfterSave($context);

                    return $item;
                }
            });



            if($context == 'import' && $importer) {
                $itemImportLog = new ItemImportLogModel();
                $itemImportLog->item_id = $savedItem->id;
                $itemImportLog->source = $importer;
                $itemImportLog->title = $savedItem->title;
                $itemImportLog->doi = $savedItem->doi;
                $itemImportLog->wos_id = $savedItem->wos_id;
                $itemImportLog->save();
            }

            return $savedItem;
        } catch (Exception $ex) {
            throw new ApplicationException($ex->getMessage());
        }
    }

    public function getItemInternalUrlAttribute($value) 
    {
        return url('item', ['slug' => str_slug(strip_tags($this->title)), 'id' => $this->id]);
    }
}
