<?php namespace Nextico\Structure\Components;

use RainLab\User\Facades\Auth;
use October\Rain\Exception\ApplicationException;
use Config;
use Cms\Classes\ComponentBase;
use Nextico\Structure\Models\Taxonomy as TaxonomyModel;
use Nextico\Structure\Models\IntegrationTaxonomy as IntegrationTaxonomyModel;
use Nextico\Structure\Models\TaxonomyConfig as TaxonomyConfigModel;
use Nextico\Structure\Classes\Search as SearchClass;
use Nextico\Structure\Classes\Taxonomies as TaxonomiesClass;
use Nextico\Structure\Classes\TaxonomyExport as TaxonomyExport;
use Nextico\Structure\Classes\Utils;
use Nextico\Structure\Components\TaxonomiesList;
use Nextico\Elasticsearch\Classes\EsItems;
use Nextico\Structure\Models\ItemBase;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Response;
use Backend;
use Illuminate\Support\Facades\Log;
use October\Rain\Support\Facades\Flash;
use Illuminate\Pagination\LengthAwarePaginator;
use System\Classes\CombineAssets;

// registered in Plugin::boot() first
use Maatwebsite\Excel\Facades\Excel;


class TaxonomiesListAdvanced extends TaxonomiesList
{

    public $taxonomiesTree;
    public $selectedTaxonomy;
    public $viewType = 'list';
    public $esClient;
    
    // params from url
    public $configIdParam;
    public $hashParam;
    
    public $taxonomyConfigRequireRating;
    public $minNumberOfRatings;
    
    // store a reference to the selected config model, if any
    public $configModel;
    
    public $currentConfig;
    public $taxonomyDefaultConfigData;
    public $dbConfigData;
    public $hashData;
    public $configData;
    public $user;
    
    public function componentDetails()
    {
        return [
          'name' => 'Taxonomies List Advanced',
          'description' => 'Display a list or tree of taxonomies on front'
        ];
    }
    
    // ran on every component call 
    public function init() 
    {
        parent::init();

        $this->page['configFormPage'] = 'advanced';
    }
  
    // ran once on page load 
    public function onRun()
    {
        // set the initial page hash here (called only at page load) to compare later with the hash of submitted data and see if it changed 
        $this->page['initialPageHash'] = $this->hashData['hash']; 
        
        $this->addCss(CombineAssets::combine([
            '/plugins/nextico/structure/assets/scss/taxonomy.scss',
        ], base_path()));

        if($this->page['isDev']) {
            $this->addJs('/plugins/nextico/structure/assets/js/search-config-form.js', 'core');
        }

        $content = $this->onSearchConfig();
        
        if (Request::ajax()) {
            return $content;
        }
    }

    public function downloadTaxonomy($taxonomyId = null, $typeId = null) 
    {
        $taxonomyId = abs($taxonomyId);
        $typeId = abs($typeId);

        $taxonomy = TaxonomyModel::find($taxonomyId);

        if(!empty($taxonomy)) {
            $filename = 'CM-' . str_slug($taxonomy->title);
        }
        elseif(in_array($typeId, range(1, 4))) {
            $taxonomyGroup = Config::get('nextico.structure::taxonomy_types.' . $typeId);
            $filename = 'CM-' . str_slug($taxonomyGroup['name']);
        }
        else {
            $filename = 'CM-taxonomy';
        }

        $filename .= '-' . date('Ymd-His') . '.xlsx';
        
        $taxonomyExport = new TaxonomyExport($taxonomyId, $typeId);

        return Excel::download($taxonomyExport, $filename);
    }

    public function onDownload() 
    {
        $taxonomyId = input('taxonomyId', '-');
        $topicId = input('topicId', '-');

        return Redirect::to('/taxonomy-download/' . $taxonomyId . '/' . $topicId);
    }

    public function downloadIntegrationTaxonomy($taxonomyId = null, $typeId = null)
    {
        $taxonomyId = abs($taxonomyId);
        $typeId = abs($typeId);

        $taxonomy = IntegrationTaxonomyModel::find($taxonomyId);

        if(!empty($taxonomy)) {
            $filename = 'iCM-' . str_slug($taxonomy->title);
        }
        elseif(in_array($typeId, range(1, 4))) {
            $taxonomyGroup = Config::get('nextico.structure::taxonomy_types.' . $typeId);
            $filename = 'iCM-' . str_slug($taxonomyGroup['name']);
        }
        else {
            $filename = 'iCM-taxonomy';
        }

        $filename .= '-' . date('Ymd-His') . '.xlsx';

        $taxonomyExport = new TaxonomyExport($taxonomyId, $typeId, [
            'modelClass' => true,
        ]);

        return Excel::download($taxonomyExport, $filename);
    }

    public function onDownloadIntegrationTaxonomy()
    {
        $taxonomyId = input('taxonomyId', '-');
        $topicId = input('topicId', '-');

        return Redirect::to('/integration-taxonomy-download/' . $taxonomyId . '/' . $topicId);
    }

    /**
     * Called from parent::init() method
     */
    public function initTaxonomyConfig($configId = null, $hash = null) 
    {
        // compute the default hash config of the taxonomy 
        $taxonomy = $this->selectedTaxonomy;

        TaxonomiesClass::$modelClass = $this->property('modelClass');
        $processedConfigData = TaxonomiesClass::processTaxonomyConfig($taxonomy, $configId, $hash, false);

        $dbConfigData = array_get($processedConfigData, 'dbConfigData', []);
        $taxonomyDefaultConfigData = array_get($processedConfigData, 'taxonomyDefaultConfigData');
        $taxonomyConfigModel = array_get($processedConfigData, 'taxonomyConfigModel');
        $this->configData = array_get($processedConfigData, 'configData');

        // see if we have a hash config and override the default config 
        $this->page['scoreRating'] = [];

        // if we specified a configId or hash and didn't find the taxonomy config, redirect to the taxonomy main page 
        if(!empty($taxonomyConfigModel)) {

            $this->configModel = $this->page['configModel'] = $taxonomyConfigModel;
            $this->page['scoreRating'] = $dbConfigData['scoreRating'];

            // replace the score rating with the post params, if they were submitted 
            $this->page['scoreRating'] = empty(input('scoreRating', [])) ? $this->page['scoreRating'] : input('scoreRating', []);

            $this->taxonomyDefaultConfigData = $taxonomyDefaultConfigData;
            $this->dbConfigData = $dbConfigData;
        }
        
        // override the values if there were some submitted
        $this->configData = [
            'advancedSearchQuery' => trim(input('advancedSearchQuery', $processedConfigData['advancedSearchQuery'])),
        ];
        
        $this->hashData = $this->generateTaxonomyConfigHash($this->configData);

    }

    public function onConfigPublish() 
    {
        $response = $this->onConfigSave(false);

        $taxonomyId = array_get($response, 'taxonomyId', null);
        $configId = array_get($response, 'configId', null);
        $hash = array_get($response, 'hash', null);
        $hasType = array_get($response, 'hasType', 1);

        if(!empty($taxonomyId) && !empty($configId) && !empty($hash)) {

            try {

                // set all the other configs config_live = 0 and set this one to 1 
                TaxonomyConfigModel::where('taxonomy_id', $taxonomyId)->where('config_live', 1)->update(['config_live' => 0]);

                // update the current taxonomy config_live = 1
                TaxonomyConfigModel::where('taxonomy_id', $taxonomyId)->where('id', $configId)->update(['config_live' => 1]);
                
                // update ElasticSearch taxonomy items 
                TaxonomiesClass::$modelClass = $this->property('modelClass');
                TaxonomiesClass::bulkUpdateItemsTaxonomyArray($taxonomyId, [], true);

                Log::info('PUBLISHED taxonomy config for Tax: ' . $this->selectedTaxonomy->id);

                Flash::success('Taxonomy configuration published!');   
                
                return $response;
            }
            catch (Exception $ex) {
                trace_log($ex);
                Log::error('Unable to save the taxonomy config for Tax: ' . $this->selectedTaxonomy->id, ['data' => $taxonomyConfig]);
                throw new ApplicationException('There was an error saving the configuration. Please try again!');
            }
        }
        
    }
    
    /**
     * On config save
     * @param $flushMessage bool weather to show a success message from this method or not 
     * @return type
     * @throws ApplicationException
     */
    public function onConfigSave($flushMessage = true) 
    {
        // Returns the signed in user
        $user = Auth::getUser();
        
        // for ajax requests, check if we actually have a user and redirect if not 
        if(empty($user)) {
            return Redirect::to('/login');
        }
        
        $advancedSearchQuery = trim(input('advancedSearchQuery', ''));

        $scoreRating = input('scoreRating');
        $top20AutomaticScore = input('top20AutomaticScore');
        $initialPageHash = input('initialPageHash');
        $hasType = input('hasType');
                
        $data = compact('advancedSearchQuery', 'scoreRating', 'top20AutomaticScore', 'hasType');
        $data['hashData'] = $this->generateTaxonomyConfigHash($data);
               
        // the data on the page was changed but not updated 
        if($data['hashData']['hash'] != $initialPageHash) {
            throw new ApplicationException("You've made changes to the configurations but didn't update! \r\n\r\nPlease click the UPDATE RESULTS button to apply the changes and generate a new set of results. \r\n\r\nIf you are happy with the updated set of results, \r\nclick SAVE CONFIG to save this configuration!");
        }

        $taxonomyConfig = [
            'user_id' => $user->id,
            'taxonomy_id' => $this->selectedTaxonomy->id, 
            'hash' => $data['hashData']['hash'],
            'config_data' => $data,
            'advanced_search_query' => $advancedSearchQuery,
        ];
        
        try {
            $taxonomyConfigModel = TaxonomyConfigModel::firstOrNew([
                'user_id' => $this->user->id,
                'hash' => $taxonomyConfig['hash']
            ]);
            
            $taxonomyConfigModel->fill($taxonomyConfig);
            $taxonomyConfigModel->save();

            Log::info('Saved the taxonomy config for Tax: ' . $this->selectedTaxonomy->id);
            trace_log($taxonomyConfig);

            if($flushMessage) {
                Flash::success('Taxonomy configuration saved!');    
            }

            return [
                'taxonomyId' => $taxonomyConfigModel->taxonomy_id,
                'configId' => $taxonomyConfigModel->id, 
                'hash' => $taxonomyConfig['hash'],
                'hasType' => $hasType,
            ];
            
        } catch (Exception $ex) {
            trace_log($ex);
            Log::error('Unable to save the taxonomy config for Tax: ' . $this->selectedTaxonomy->id, ['data' => $taxonomyConfig]);
            throw new ApplicationException('There was an error saving the configuration. Please try again!');
        }
    }

    public function cleanQuery($query) {
        $query = preg_replace('#[^\w-]{1}#i', ' ', $query);
        $query = strtolower(preg_replace('#\s+#i', ' ', $query)); 
        return $query;
    }
    
    /**
     * On page update 
     * @return boolean
     */
    public function onSearchConfig() 
    {
        if(!$this->selectedTaxonomy) {
            return false;
        }

        $advancedSearchQuery = input('advancedSearchQuery', $this->configData['advancedSearchQuery']);

        $page = $this->getCurrentPage();
        
        $result = $this->getItems(['query' => $advancedSearchQuery], $page);

        // there was an error searching 
        if($result === false) {
            return [];
        }
            
        $this->page['totalResults'] = $result['hits']['total'];
        
        $size = $this->getPageSize(count($result['hits']['hits']));
        $size = $this->property('perPage') ? $this->property('perPage') : 100;
        $this->page['perPage'] = $size;
        $this->page['items'] = $result['hits']['hits'];
        
        $this->page['resultsStart'] = ($page - 1) * $size + 1;
        $this->page['resultsEnd'] = min($page * $size, $this->page['totalResults']);
        

        $this->page['avg20'] = $result['hits']['avg20'];
        $this->page['avg50'] = $result['hits']['avg50'];
        $this->page['avg100'] = $result['hits']['avg100'];

        $this->page['inputData'] = compact('advancedSearchQuery');
        
        $this->page['isDev'] = $this->property('isDev');
        
        if($this->page['isDev']) {
            $paginatorPath = '/taxonomies-dev/' . $this->selectedTaxonomy->id;
            $partial = '@_items-list-dev';
        }
        else {
            $paginatorPath = '/taxonomies/' . $this->selectedTaxonomy->id;
            $partial = '@_detail-view-list';
        }
        
        $paginator = new LengthAwarePaginator([], min($this->page['totalResults'], (10000 - $this->page['perPage'])), $this->page['perPage'], $page, []);
        $paginator->setPath($paginatorPath);
        //dd($this->page['perPage'], $paginator); 
        $this->page['paginator'] = $paginator;

        return [
            '#search-results-holder' => $this->renderPartial($partial),
            '#config-hash-holder' => $this->renderPartial('@_config-hash'),
        ];
        
    }
        
    public function generateTaxonomyConfigHash($configData = []) 
    {
        $hashString = isset($configData['advancedSearchQuery']) ? $configData['advancedSearchQuery'] : '';
                
        return [
            'hash' => md5($hashString), 
            'hashString' => $hashString, 
        ];
        
    }
    
    public function getItems($inputParams = [], $page = 1) 
    {
        
        $page = $page < 1 ? 1 : $page;
        $size = $this->getPageSize();
        $from = ($page - 1) * $size;

        $searchClass = new SearchClass;

        $items = $searchClass->getAdvancedSearchResults($inputParams, $page, $size, [

            // leave commented out to use the same fields from the Search class
            // "title",
            // "abstract",
            // "extracted_abstract",
            // "original_title",
            // "original_abstract",
            // "subtitle",
            // "authors_names",
            // "meta_data",
            // // "table_of_contents",
            // "project_id",
            // "project_acronym",
            // "isbn",
            // "eisbn",
            // "issn",
            // "eissn",
            // "doi",
        ]);
        $items = $this->processItems($items);

        // dd($items); 

        return $items;
        
    }
  
}