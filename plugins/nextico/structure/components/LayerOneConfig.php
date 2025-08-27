<?php namespace Nextico\Structure\Components;

use RainLab\User\Facades\Auth;
use October\Rain\Exception\ApplicationException;
use Config;
use Cms\Classes\ComponentBase;
use Nextico\Structure\Classes\Search as SearchClass;
use Nextico\Structure\Classes\Utils;
use Nextico\Structure\Components\TaxonomiesList;
use Nextico\Elasticsearch\Classes\EsItems;
use Nextico\Structure\Models\ItemBase;
use Nextico\Structure\Models\LayerOneSettings;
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


class LayerOneConfig extends TaxonomiesList
{
    public $user;
    
    public function componentDetails()
    {
        return [
          'name' => 'Layer 1 Config',
          'description' => 'Advanced Search form for configuring Layer 1 query'
        ];
    }

    // ran on every component call 
    public function init() 
    {
        // Returns the signed in user
        $user = Auth::getUser();
        
        if(empty($user)) {
            return Redirect::to('/login', 302);
        }
        
        $this->user = $this->page['user'] = $user;
        
    }
  
    // ran once on page load 
    public function onRun()
    {
        parent::onRun();

        $this->addJs('/plugins/nextico/structure/assets/js/layer-one-config-form.js', 'core');

        $content = $this->onSearchConfig();
        
        if (Request::ajax()) {
            return $content;
        }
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
        
        $advancedSearchQuery = trim(input('advancedSearchQuery', ''));
        
        try {

            LayerOneSettings::set('layer_one_advanced_search', $advancedSearchQuery);
            trace_log([
                'user_id' => $user->id, 
                'user_name' => $user->name,
                'layer_one_query' => $advancedSearchQuery
            ]);

        } catch (Exception $ex) {
            trace_log($ex);
            Log::error('Unable to save the Layer 1 Advanced Search Query:', $advancedSearchQuery);
            throw new ApplicationException('There was an error saving the configuration. Please try again!');
        }

        Flash::success('The Layer 1 config was updated');

    }

    /**
     * On page update 
     * @return boolean
     */
    public function onSearchConfig() 
    {

        $advancedSearchQuery = input('advancedSearchQuery', LayerOneSettings::get('layer_one_advanced_search', ''));

        $page = $this->getCurrentPage();
        
        $result = $this->getItems(['query' => $advancedSearchQuery], $page);

        // there was an error searching 
        if($result === false) {
            return [];
        }
            
        $this->page['totalResults'] = $result['hits']['total'];
        
        $size = $this->getPageSize(count($result['hits']['hits']));
        $size = $size ? $size : ($this->property('perPage') ? $this->property('perPage') : 100);
        $this->page['perPage'] = $this->property('perPage') ? $this->property('perPage') : 100;
        $this->page['items'] = $result['hits']['hits'];
        
        $this->page['resultsStart'] = ($page - 1) * $size + 1;
        $this->page['resultsEnd'] = min($page * $size, $this->page['totalResults']);

        $this->page['inputData'] = compact('advancedSearchQuery');

        $paginatorPath = '/layer-one-config';
        
        $paginator = new LengthAwarePaginator([], min($this->page['totalResults'], (10000 - $this->page['perPage'])), $this->page['perPage'], $page, []);
        $paginator->setPath($paginatorPath);
        $this->page['paginator'] = $paginator;

        return [
            '#search-results-holder' => $this->renderPartial('@_items-list-dev'),
        ];
        
    }

    public function getItems($inputParams = [], $page = 1) 
    {
        
        $page = $page < 1 ? 1 : $page;
        $size = $this->getPageSize();
        $from = ($page - 1) * $size;

        $searchClass = new SearchClass([
            'indexName' => 'items_bulk',
            'typeName'  => 'item',
        ]);

        $items = $searchClass->getAdvancedSearchResults($inputParams, $page, $size, [
            "title",
            "abstract",
            "extracted_abstract"
        ]);
        $items = $this->processItems($items);

        return $items;
        
    }

  
}