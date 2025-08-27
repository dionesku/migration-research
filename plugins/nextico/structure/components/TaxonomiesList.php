<?php namespace Nextico\Structure\Components;

use RainLab\User\Facades\Auth;
use October\Rain\Exception\ApplicationException;
use Config;
use Cms\Classes\ComponentBase;
// use Nextico\Structure\Models\Taxonomy as TaxonomyModel;
// use Nextico\Structure\Models\IntegrationTaxonomy as IntegrationTaxonomyModel;
use Nextico\Structure\Models\TaxonomyConfig as TaxonomyConfigModel;
use Nextico\Structure\Classes\Utils;
use Nextico\Structure\Classes\Taxonomies as TaxonomiesClass;
use Nextico\Elasticsearch\Classes\EsItems;
use Nextico\Structure\Models\ItemBase;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Log;
use October\Rain\Support\Facades\Flash;
use Illuminate\Pagination\LengthAwarePaginator;
use SystemException;

class TaxonomiesList extends ComponentBase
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
          'name' => 'Taxonomies List',
          'description' => 'Display a list or tree of taxonomies on front'
        ];
    }
    
    /**
     * Component core function to define components properties available for admins to set
     * @return array
     */
    public function defineProperties()
    {
        return [
            'id' => [
                'title' => 'Item ID',
                'description' => 'Select an id to display the details page and items list for that taxonomy',
                'type' => 'text',
                'required' => false,
                'default' => '',
            ],
            'modelClass' => [
                'title' => 'Model class',
                'description' => 'Select the model class',
                'type' => 'dropdown',
                'required' => true,
                'default' => 'Nextico\\Structure\\Models\\Taxonomy',
            ],
            'hasType' => [
                'title' => 'Has type',
                'description' => 'Select the model class',
                'type' => 'dropdown',
                'options' => [0 => 'No', 1 => 'Yes'],
                'required' => true,
                'default' => 0,
            ],
            'perPage' => [
                'title' => 'Items per page',
                'description' => 'Select the number of items to show per page',
                'type' => 'dropdown',
                'required' => true,
                'default' => 300,
            ],
            'detailUri' => [
                'title' => 'The URI for the taxonomy detail pages',
                'type' => 'text',
                'required' => false,
                'default' => 'taxonomies',
            ],
            'isDev' => [
                'title' => 'Is Dev page',
                'description' => 'Wheather the page is a dev page or live page',
                'type' => 'checkbox',
                'required' => false,
                'default' => false,
            ],
            'linkToDetails' => [
                'title' => 'Link to topic pages',
                'description' => 'Wheather the topics in list should link to topic details page',
                'type' => 'checkbox',
                'required' => false,
                'default' => true,
            ],
        ];
    }
    
    public function getPerPageOptions() {
        $options = array_combine(range(10, 100, 10), range(10, 100, 10));
        $options[300] = 300;
        
        return $options;
    }

    public function getModelClassOptions() 
    {
        return [
            'Nextico\\Structure\\Models\\Taxonomy' => 'Migration Research',
            'Nextico\\Structure\\Models\\IntegrationTaxonomy' => 'Integration Practices',
        ];
    }
    
    public function getPageSize($total = null) {
        $size = $total !== null ? min($total, $this->property('perPage')) : $this->property('perPage');
        return $size;
    }
    
    // ran on every component call 
    public function init() 
    {
        // Returns the signed in user
        $user = Auth::getUser();
        
        if($isDev = $this->property('isDev') && empty($user)) {
            return Redirect::to('/login', 302);
        }
        
        $this->user = $this->page['user'] = $user;
        
        $id = $this->property('id');

        $isDev = $this->property('isDev');
        $this->page['isDev'] = $isDev;

        $this->page['linkToTopicDetails'] = $this->property('linkToDetails');
        
        $this->configIdParam = $this->param('configId');
        $this->hashParam = $this->param('hash');
        
        $this->page['selectedTaxonomy'] = null;
        

        if($id) {
            $this->viewType = 'detail';
            
            $this->esClient = EsItems::instance('items', 'item');
            
            // $taxonomy = TaxonomyModel::where('id', $id)->first();
            $taxonomy = $this->property('modelClass')::where('id', $id)->first();

            if(empty($taxonomy)) {
                return \Response::make($this->controller->run('404'), 404);
            }
            $this->page['selectedTaxonomy'] = $this->selectedTaxonomy = $taxonomy;
        } 
        else {
            // $this->taxonomiesTree = TaxonomyModel::getTaxonomyTree();
            $this->taxonomiesTree = $this->property('modelClass')::getTaxonomyTree();
            // Utils::dd($this->taxonomiesTree);
        }
        
        if($id) {
            $this->initTaxonomyConfig($this->configIdParam, $this->hashParam); 
        }
    }

    // ran once on page load 
    public function onRun()
    {
        // set the initial page hash here (called only at page load) to compare later with the hash of submitted data and see if it changed 
        $this->page['initialPageHash'] = $this->hashData['hash']; 
        
        if($this->page['isDev']) {
            $this->addJs('/plugins/nextico/structure/assets/js/search-config-form.js', 'core');
        }
        
        $content = $this->onSearchConfig();
        
        if (Request::ajax()) {
            return $content;
        }
    }
    
    public function initTaxonomyConfig($configId = null, $hash = null) 
    {
        $minNumberOfRatings = Config::get('nextico.structure::taxonomy_config_min_number_of_ratings');
        $taxonomyConfigRequireRating = Config::get('nextico.structure::taxonomy_config_require_rating');
        
        $this->minNumberOfRatings = $this->page['minNumberOfRatings'] = $minNumberOfRatings;
        $this->taxonomyConfigRequireRating = $this->page['taxonomyConfigRequireRating'] = $taxonomyConfigRequireRating;
        
        // compute the default hash config of the taxonomy 
        $taxonomy = $this->selectedTaxonomy;

        $processedConfigData = TaxonomiesClass::processTaxonomyConfig($taxonomy, $configId, $hash);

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
            'query' => $this->cleanQuery(input('query', isset($this->configData['query']) ? $this->configData['query'] : '')),
            'kw' => input('kw', isset($this->configData['kw']) ? $this->configData['kw'] : []),
            'kwc' => input('kwc', isset($this->configData['kwc']) ? $this->configData['kwc'] : []),
        ];
        
        $this->hashData = $this->generateTaxonomyConfigHash($this->configData);

    }
    
    /**
     * On config save
     * @return type
     * @throws ApplicationException
     */
    public function onConfigSave() 
    {
        // Returns the signed in user
        $user = Auth::getUser();
        
        // for ajax requests, check if we actually have a user and redirect if not 
        if(empty($user)) {
            return Redirect::to('/login');
        }
        
        $query = input('query');
        $kwc = input('kwc');
        $kw = input('kw');
        $scoreRating = input('scoreRating');
        $top20AutomaticScore = input('top20AutomaticScore');
        $initialPageHash = input('initialPageHash');
        
        $scoreCount = !empty($scoreRating) ? count($scoreRating) : 0;
        $score = 0;
        $percent = 0;

        if($this->taxonomyConfigRequireRating && $scoreCount < $this->minNumberOfRatings) {
            throw new ApplicationException('Please rate the top ' . $this->minNumberOfRatings . ' results before saving!');
        }
        
        if($scoreCount > 0) {
            foreach($scoreRating as $v) {
                $score += $v['score'];
            } 
            $percent = round(($score / $scoreCount) * 100, 2);
        }
        
        $data = compact('query', 'kwc', 'kw', 'scoreRating', 'score', 'percent', 'scoreCount', 'top20AutomaticScore');
        
        $data['hashData'] = $this->generateTaxonomyConfigHash($data);
               
        // the data on the page was changed but not updated 
        if($data['hashData']['hash'] != $initialPageHash) {
            throw new ApplicationException('You\'ve made changes to the configurations but didn\'t update! Please hit the UPDATE button to apply the changes and save the configuration in the updated page!');
        }

        $taxonomyConfig = [
            'user_id' => $user->id,
            'taxonomy_id' => $this->selectedTaxonomy->id, 
            'hash' => $data['hashData']['hash'],
            'config_data' => $data,
        ];
        
        try {
            $taxonomyConfigModel = TaxonomyConfigModel::firstOrNew([
                'user_id' => $this->user->id,
                'hash' => $taxonomyConfig['hash']
            ]);
            
            $taxonomyConfigModel->fill($taxonomyConfig);
            $taxonomyConfigModel->save();
            
            Log::info('Saved the taxonomy config for Tax: ' . $this->selectedTaxonomy->id, ['data' => $taxonomyConfig]);
            
        } catch (Exception $ex) {
            trace_log($ex);
            Log::error('Unable to save the taxonomy config for Tax: ' . $this->selectedTaxonomy->id, ['data' => $taxonomyConfig]);
            throw new ApplicationException('There was an error saving the configuration. Please try again!');
        }
        
        Flash::success('Taxonomy configuration saved!');      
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
    public function onSearchConfig() {

        if(!$this->selectedTaxonomy) {
            return false;
        }

        $input = input();
        
        $query = input('query', $this->configData['query']);
        $query = TaxonomiesClass::cleanQuery($query);       
        
        $queryType = 2;
        
        $keywords = input('kw', $this->configData['kw']);
        $keywordsChecked = input('kwc', $this->configData['kwc']);
        
        //dd($keywords, $keywordsChecked);
        
        if(!empty($keywordsChecked)) {
            $keywordsSelected = array_intersect_key($keywords, array_flip($keywordsChecked));
        }
        else {
            $keywordsSelected = $keywords;
        }
        
        //dd($query, $keywordsSelected, $queryType); 
        $page = $this->getCurrentPage();
        
        $result = $this->getTaxonomyItems($query, $keywordsSelected, $page);
            
        $this->page['totalResults'] = $result['hits']['total'];
        
        $size = $this->getPageSize(count($result['hits']['hits']));
        $size = $size ? $size : ($this->property('perPage') ? $this->property('perPage') : 100);
        $this->page['perPage'] = $this->property('perPage') ? $this->property('perPage') : 100;
        $this->page['items'] = $result['hits']['hits'];
        
        $this->page['resultsStart'] = ($page - 1) * $size + 1;
        $this->page['resultsEnd'] = min($page * $size, $this->page['totalResults']);
        

        $this->page['avg20'] = $result['hits']['avg20'];
        $this->page['avg50'] = $result['hits']['avg50'];
        $this->page['avg100'] = $result['hits']['avg100'];

        $this->page['queryType'] = $queryType;
        $this->page['inputData'] = compact('query', 'alg', 'keywords', 'keywordsChecked', 'queryTypes', 'queryType');
        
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
        $this->page['paginator'] = $paginator;

        return ['#search-results-holder' => $this->renderPartial($partial)];
    }
    
    public function getCurrentPage() {
        return intval(input('page', 1));
    }
    
    public function generateTaxonomyConfigHash($configData = []) 
    {
        
        $selectedTaxonomy = $this->selectedTaxonomy;
        $layer1Keywords = Utils::getLayer1Keywords();
        
        $configData['query'] = $this->cleanQuery($configData['query']); 
        
        $queryArray = array_unique(explode(' ', $configData['query']));
        $selectedQueryArray = [];
        
        foreach($queryArray as $k => $v) {
            $v = trim($v);
            if(!empty($v)) { 
                $selectedQueryArray[] = $v; 
            }
        }
        
        $queryString = 'query: ' . implode(' | ', $selectedQueryArray);
        
        $selectedKeys = array_flip($configData['kwc']);
        $selectedKeywords = array_unique(array_intersect_key($configData['kw'], $selectedKeys));
        $selectedKeywordsArray = [];
        
        foreach($selectedKeywords as $k => $v) {
            $v = trim($v); 
            if(!empty($v)) {
                $selectedKeywordsArray[] = $v;
            }
        }
        
        $hashArray = array_merge($selectedQueryArray, $selectedKeywordsArray); 
        sort($hashArray); 
        $hashString = implode(' | ', $hashArray);

        $hashString = strtolower($queryString . ' // keywords: ' . trim(preg_replace('#\s+#', ' ', $hashString)) 
                 . ' // layer 1 keywords: ' . trim(preg_replace('#\s+#', ' ', implode(' | ', $layer1Keywords['aggsWildcards'])))
                 . ' // layer 1 phrases: ' . trim(preg_replace('#\s+#', ' ', implode(' | ', $layer1Keywords['aggsPhrasePrefixes']))));
        
        return [
            'hash' => md5($hashString), 
            'hashString' => $hashString, 
        ];
        
    }
    
    public function getTaxonomyItems($title = '', $keywords = [], $page = 1) 
    {
        $page = $page < 1 ? 1 : $page;
        $size = $this->getPageSize();
        $from = ($page - 1) * $size;

        $searchParams = TaxonomiesClass::prepareSearchParams($title, $keywords);
        $searchParams['index'] = 'items';
        $searchParams['type'] = 'item';
        $searchParams['body']['from'] = $from;
        $searchParams['body']['size'] = $size;

        // highlight the search terms 
        $searchParams['body']['highlight'] = [
            'fields' => [
                'title' => new \stdClass(),
                'abstract' => new \stdClass(), 
                'extracted_abstract' => new \stdClass(),
                "subtitles" => new \stdClass(),
                "authors_names" => new \stdClass(),
                "table_of_contents" => new \stdClass(),
                "url" => new \stdClass(),
                "project_id" => new \stdClass(),
                "project_acronym" => new \stdClass(),
                "isbn" => new \stdClass(),
                "eisbn" => new \stdClass(),
                "issn" => new \stdClass(),
                "eissn" => new \stdClass(),
                "doi" => new \stdClass()
            ], 
            'pre_tags' => ['<em class="highlight">'],
            'post_tags' => ['</em>'], 
            'fragment_size' => 3000,
            // we only want to highlight terms from the explicit search string, not the ones from Layer1 or Taxonomy
            'highlight_query' => $searchParams['body']['query'], 
        ];

        //dd($searchParams['body']); 
        // Utils::dd($searchParams['body']); 

        $items = $this->esClient->search($searchParams);
        $items = $this->processItems($items);

        return $items;
    }
    
    public function getTypeById($typeId) {
        return ItemBase::getTypeById($typeId);
    }
    
    public function processItems($items) 
    {
        if(empty($items)) {
            return $items;
        }
        
        $maxScore = isset($items['hits']['max_score']) ? $items['hits']['max_score'] : 100;

        
        $items['hits']['hits'] = array_map(function($item) use($maxScore) 
        {
            $item['_source']['score_percent'] = round(($item['_score'] / $maxScore)*100, 4);

            if(isset($item['highlight'])) {
                foreach($item['highlight'] as $k => $v) {
                    $item['_source'][$k] = implode(' ', $item['highlight'][$k]);
                }
            }
            
            return $item;
            
        }, $items['hits']['hits']);
        
        $count = 1; 
        $sum = 0;
        
        $avg20 = 0;
        $avg50 = 0;
        $avg100 = 0;
        
        foreach($items['hits']['hits'] as $k => $v) {
            
            $itemScore = $v['_source']['score_percent'];
            $sum += $itemScore;
            
            if($count <= 20) {
                $avg20 = round(($sum/$count), 2);
            }
            if($count <= 50) {
                $avg50 = round(($sum/$count), 2);
            }
            if($count <= 100) {
                $avg100 = round(($sum/$count), 2);
            }
            $count++;
        }
        
        $items['hits']['avg20'] = $avg20;
        $items['hits']['avg50'] = $avg50;
        $items['hits']['avg100'] = $avg100;
        
        return $items;
    }

  
}