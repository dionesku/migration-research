<?php namespace Nextico\Structure\Components;

use Config;
use Cms\Classes\ComponentBase;
use Illuminate\Support\Facades\Input;
use October\Rain\Database\Collection;
use Nextico\Structure\Classes\Search as SearchClass;
use Nextico\Structure\Models\Entity as EntityModel;
use Nextico\Structure\Models\ItemBase as ItemBaseModel;
use Nextico\Structure\Models\Taxonomy as TaxonomyModel;
use October\Rain\Support\Facades\Flash;
use Illuminate\Support\Facades\Redirect;
use Nextico\Crawler\Models\DoiFile;
use Nextico\Structure\Classes\Utils;
use RainLab\User\Facades\Auth;

class ItemFormFront extends ComponentBase
{
    
    /**
     * Instance of the formController 
     */
    public $formController; 
    
    /**
     * Holds a collection of itemTypes
     * @var collection 
     */
    public $itemTypes;
    
    /**
     * Holds an array of Book types
     * @var collection 
     */
    public $bookTypes;
    
    /**
     * Hold the current item type meta
     * @return type
     */
    public $selectedType;
    
    public $languages; 
    
    public $taxonomiesTree;
    
    public function componentDetails()
    {
        return [
          'name' => 'ItemForm Front Component',
          'description' => 'Item creation backend form used in the front-end'
        ];
    }
    
    /**
     * Component core function to define components properties available for admins to set
     * @return array
     */
    public function defineProperties()
    {
        return [
            'typeId' => [
                'title'             => 'Item Type',
                'description'       => 'For which type of item is this form',
                'type'              => 'dropdown',
                'required'          => true,
                'default'           => '',
            ],
        ];
    }
    
    public function getTypeIdOptions() {
        
        return ItemBaseModel::getTypesFrontend()->pluck('name', 'id')->toArray();
        
        
    }
      
    public function onRun()
    { 
        if(get('id')) {
            $this->onItemSearch();
        }
        elseif(get('doi')) {
            $this->onDoiSearch(); 
        }
        else {
            $this->initComponentParams();
        }

        $this->addJs('/plugins/nextico/structure/assets/js/item-form-general.js', 'core');
        
    }
    
    public function onRefresh() 
    {
        $this->initComponentParams();
        return ['#cm-item-form-holder' => $this->renderPartial('itemFormFront::_item-form')];   
    }
    
    public function onItemSave()
    {      

        $typeId = post('Item[type]', null);

        // use this to validate the typeId 
        // if not valid, will throw an exception 
        $type = ItemBaseModel::getTypeById($typeId);
        
        $modelName = ItemBaseModel::getModelName($typeId);
        $data = array_merge(post($modelName), post('Item'));
        
        try {
            
            $data['context'] = in_array(post('context', null), ['import', 'frontend', 'update']) ? post('context') : 'frontend';

            $item = ItemBaseModel::createItem($data, $data['context']);

            if(!empty($item)) {
                Flash::success('Item saved!');
            }
            else {
                Flash::error('There was an error saving the item!');
            }

            // return Redirect::to('/my-submissions');
            // return ['#page-body' => $this->renderPartial('itemFormFront::_success-overlay')];

            
        } catch (Exception $ex) {
            dd($ex->getMessage());
        }
        
        
        return ['error' => $item];
    }

    public function onBulkDoiSubmit() {

        $user = Auth::getUser();

        if(!$user) {
            return Redirect::to('/login');
        }

        $fileField = 'bulk-doi-file';
        $file = Input::file($fileField);

        if(empty($file)) {
            Flash::error('Please select a CSV file containing a column of DOI codes to import!');

            return false;
        }

        $mime = $file->getMimeType();
        $extension = $file->getClientOriginalExtension();

        if($extension !== 'csv') {
            Flash::error('Please upload a CSV file with a single column of DOIs');
            return false;
        }

        if ($file->isValid()) {
            try {
                $newFilePath = base_path('storage/app/uploads/dois');
                $newFileName = 'doi-import-list-' . $user->id . '--' . date('Y-m-d_His_') . microtime(true) . '.' . $extension;
                $file->move($newFilePath, $newFileName);

                $doiFile = new DoiFile();
                $doiFile->doisFile = $newFilePath . '/' . $newFileName;
                $doiFile->save();

                Flash::success('Your file was uploaded successfully. You\'ll get an email when the import was completed.'); 

                return Redirect::to('/submit-item');

            } catch (\Throwable $th) {
                trace_log($th);
                Flash::error('There was an error uploading your file.');
            }
        }
        else {
            Flash::error('The uploaded file is invalid. Please try another file.');
        }
    }

    public function onItemSearch() 
    {
        $id = intval(get('id', 0));

        if(!empty($id)) {

            $searchClass = new SearchClass;
            $esItems = $searchClass->searchByIds([$id]);
            if(isset($esItems['hits']['hits'][0]['_source'])) {
                $esItemArray = $esItems['hits']['hits'][0]['_source'];
                if(isset($esItemArray['taxonomy_ids'])) {
                    $esItemArray['taxonomies'] = TaxonomyModel::whereIn('id', $esItemArray['taxonomy_ids'])->get()->toArray();
                    unset($esItemArray['taxonomy_ids']); 
                }  
            }
            else {
                $esItemArray = [];
            }
            
            $item = ItemBaseModel::where('id', $id)
                ->with('taxonomies')
                ->with('keywords')
                ->with('parent')
                ->with('publisher')
                ->with('funding_organisation')
                ->first();

            if(!empty($item)) {
                $itemArray = $item->toArray();

                $itemDataArray = Utils::mergeItemArrays([
                    $esItemArray,
                    $itemArray,
                ]);
                
                $this->setProperty('typeId', $itemDataArray['type']);
                $this->initComponentParams($itemDataArray);

                $this->page['context'] = 'update'; 

                return ['#doi-search-holder' => $this->renderPartial('itemFormFront::default')];
            }
            else {
                return \Response::make($this->controller->run('404'), 404);
            }

        }
    }
    
    public function onDoiSearch() 
    {
        
        $doiCode = input('doi');

        // we pass this from submit-item DOI search form, to trigger redirect to item form if DOI is found
        $redirectToItemForm = input('redirectToItemForm');
        
        if(empty($doiCode)) {
            Flash::error('Please input a DOI code to search!');
            return [];
        }
        
        $searchClass = new SearchClass;
        $itemDataArray = $searchClass->getItemDataByDoi($doiCode);
        
        if(empty($itemDataArray) || !isset($itemDataArray['title'])) {
            Flash::error('The item with the DOI code ' . $doiCode . ' was not found!');
            return [];
        }

        if($redirectToItemForm) {
            return Redirect::to('/item-form?doi=' . $doiCode);
        }

        $this->setProperty('typeId', $itemDataArray['type']);
        $this->initComponentParams($itemDataArray);

        return ['#doi-search-holder' => $this->renderPartial('itemFormFront::default')];
        
    }

    public function initComponentParams($itemData = []) 
    {
        
        if(!empty($itemData)) {
            //dd($itemData); 
        }
        
        $this->itemTypes = ItemBaseModel::getTypesFrontend();
        $itemType = post('Item[type]', $this->property('typeId'));

        if(!empty($itemData)) {
            // populate the item form fields from related models
            
            $itemData['topics'] = (new Collection(array_get($itemData, 'taxonomies', [])))->pluck('id');
            $itemData['keywordsData'] = (new Collection(array_get($itemData, 'keywords', [])))->pluck('title', 'id');

            if(isset($itemData['publisher_id']) && !empty($itemData['publisher_id'])) {
                $publisher = EntityModel::find($itemData['publisher_id']);
                if(!empty($publisher)) {
                    $itemData['publisher'] = $publisher;
                }
            }

            $itemData['publisher_name'] = array_get($itemData, 'publisher.organisation_name', '');
            $itemData['publisher_url'] = array_get($itemData, 'publisher.url', '');
            $itemData['publisher_city'] = array_get($itemData, 'publisher.city', '');
            $itemData['publisher_country'] = array_get($itemData, 'publisher.country', '');                

            $itemData['funding_organisation_name'] = array_get($itemData, 'funding_organisation.organisation_name', '');
            $itemData['funding_organisation_url'] = array_get($itemData, 'funding_organisation.url', '');
            $itemData['funding_organisation_funding_scheme'] = array_get($itemData, 'funding_organisation.organisation_scheme', '');       

            $itemData['parent_data_title'] = array_get($itemData, 'parent.title', '');                
            $itemData['parent_data_original_title'] = array_get($itemData, 'parent.original_title', '');                
            $itemData['parent_data_url'] = array_get($itemData, 'parent.url', '');  
        }

        $this->selectedType = $itemType && isset($this->itemTypes[$itemType]) ? $this->itemTypes[$itemType] : $this->itemTypes->first();
        $itemType = $this->selectedType['id'];

        $controllerClass = ItemBaseModel::getControllerClass($itemType);
        
        // Build a back-end form with the context of ‘frontend’
        $formController = new $controllerClass();
        $formController->create('frontend');
        
        // Append the formController to the page
        $this->page['form'] = $formController;
        $this->page['formWidget'] = $formController->formGetWidget(); 
        //dd($itemData); 

        unset($itemData['publisher']);
        // unset($itemData['topics']);
        unset($itemData['keywords']);
        unset($itemData['parent']);
        if(!empty($itemData)) {
	    unset($itemData['parent']);
            $this->page['formWidget']->setFormValues($itemData);
        }
        // dd($itemData); 
        $this->page['itemData'] = $itemData;
        
        $this->page['bookTypes'] = $this->bookTypes = Config::get('nextico.structure::book_types');
        $this->page['languages'] = $this->languages = Config::get('nextico.structure::language_codes');

        // get the taxonomies tree, keyed by type 
        $this->taxonomiesTree = TaxonomyModel::getTaxonomyTree();
        
        //$this->page['item'] = post('Item');
        $this->page['typeId'] = $this->selectedType['id'];
        $this->page['typeName'] = $this->selectedType['name'];
        $this->page['authorRoles'] = Config::get('nextico.structure::items_entities_roles');
        
        
        
    }
  
}
