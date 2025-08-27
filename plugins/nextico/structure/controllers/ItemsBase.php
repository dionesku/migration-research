<?php

namespace Nextico\Structure\Controllers;

use Backend\Classes\Controller;
use BackendMenu;
use Config;
use DB;
use Lang;
use Flash;
use October\Rain\Database\Collection;
use Input;
use Nextico\Structure\Classes\Import;
use Nextico\Structure\Models\ItemBase as ItemBaseModel;
use Nextico\Structure\Models\Taxonomy as TaxonomyModel;
use Nextico\Structure\Models\Entity as EntityModel;
use Response;
use Backend\Behaviors\ListController;
use Nextico\Elasticsearch\Classes\EsItems;
use October\Rain\Exception\ApplicationException;


class ItemsBase extends Controller {

    use \Backend\Traits\FormModelSaver;
    
    /**
     * @var string Default context for "create" pages.
     */
    const CONTEXT_CREATE = 'create';

    /**
     * @var string Default context for "update" pages.
     */
    const CONTEXT_UPDATE = 'update';

    /**
     * @var string Default context for "preview" pages.
     */
    const CONTEXT_PREVIEW = 'preview';
    
    public $implement = [
        'Backend\Behaviors\ListController',
        'Backend\Behaviors\FormController',
        'Backend\Behaviors\RelationController',  
        'Nextico\Structure\Behaviors\TaxonomiesController',
    ];
    
    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';
    public $relationConfig = '$/nextico/structure/controllers/itemsbase/config_relation.yaml';
    
    public $requiredPermissions = [
        'manage_content',
        'manage_items'
    ];
    
    public $esItems;
    
    protected $context;
    
    /**
     * @var \Backend\Widgets\Form Reference to the widget object.
     */
    protected $formWidget;

    public function __construct() {
        
        parent::__construct();
        BackendMenu::setContext('Nextico.Structure', 'main-menu-item2');
        
        // get the esItems instance; 
        // if the index doesn't exist, it will attempt to create it
        // will also throw an ApplicationException of the ES engine is stopped 
        $this->esItems = EsItems::instance('items', 'item');
        
    }
    
    /**
     * Controller override: Extend supplied model
     * @param Model $model
     * @return Model
     */
    public function listExtendModel($model, $definition = null)
    {
        //dd($model); 
        return $model;
    }

    /**
     * Alter the Item form fields 
     * 
     * @param type $form
     */
    public function formExtendFields($form) {
        
        
        if($form->context !== 'frontend') {
            // prepare the taxonomy tabs 
            $tabFields = TaxonomyModel::getTaxonomyTabFields();
            $form->addTabFields($tabFields);
        }
        

    }
        
    /**
     * Intercept the form after saving and preprocess the tax field into actual item::taxonomies 
     * The item::tax field is unset in item::beforeValidate 
     * @param type $model
     */
    public function formAfterSave($model) {
        
        $this->formWidget = $this->formGetWidget(); 
        $formData = $this->formWidget->getSaveData();
        
        $sessionKey = $this->formWidget->getSessionKey();
        
        
        // handle author repeater submission as deferred data
        $authorOptions = [];

        if(isset($formData['_authors'])) {
            foreach($formData['_authors'] as $k => $v) {
                if(isset($v['entity_id']) && !empty($v['entity_id']) && isset($v['entity_role']) && !empty($v['entity_role'])) {
                    $authorId = $v['entity_id'];
                    $roleId = $v['entity_role'];
                    $authorOptions[$authorId] = [
                        'entity_role' => $roleId,
                    ];
                }
            }
        }

        // sync authors relation with deferred data 
        $model->authors()->sync($authorOptions, $sessionKey);
                
        // call the formAfterSave from the TaxonomiesController behavior
        parent::formAfterSave($model);

    }
    
    /**
     * Seed method
     * requires seed_tables permission
     * @param string $modelClass one of the ItemTypes models: Book, Journal, JournalArticle etc. 
     */
    public function seed($modelClass = null) {
        
        
        if ($this->user->hasAccess('seed_tables')) {
            
            ini_set('memory_limit', '800M');
            ini_set('max_execution_time', 120);

            $modelClass = 'Nextico\Structure\Models\\' . $modelClass;
            $item =  $modelClass::first();

            for($x=0; $x<1; $x++) {

                $items = [];

                for($i=0; $i<200; $i++) {

                     $item->title = \Faker\Provider\Lorem::sentence(12);
                     $item->abstract = \Faker\Provider\Lorem::paragraphs(3, true);
                     $item->original_abstract = \Faker\Provider\Lorem::paragraphs(3, true);
                     $item->table_of_contents = \Faker\Provider\Lorem::paragraphs(3, true);
                     $bookData = $item->toArray();
                     unset($bookData['id']);
                     unset($bookData['_authors']);
                     unset($bookData['authors']);
                     $items[] = $bookData;

                }

                $modelClass::insert($items);
            }
            
        }
        
        
        else {
            return Response::make('Access denied!', 403);
        }
        
        
    }
    
    /**
     * Helper method to reset/empty the items database
     * @return type
     */
    public function onDeleteAll() 
    {


        $esItemsBulkIndex = Config::get('nextico.structure::current_items_bulk_index_name');

        ItemBaseModel::truncate();
        ItemBaseModel::authors()->truncate();
        DB::table('nextico_structure_entity_item')->truncate();

        $this->esItems->truncateEsIndex($esItemsBulkIndex);

        // updated method from 
        // /modules/backend/behaviors/ListController.php::index_onDelete()
        
        /*
         * Establish the list definition
         */
        $definition = post('definition', $this->primaryDefinition);
        
        return $this->listRefresh($definition);
        
        
    }

}
