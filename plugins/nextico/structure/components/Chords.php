<?php namespace Nextico\Structure\Components;

use Auth;
use Nextico\Structure\Components\Search as SearchComponent;
use Nextico\Structure\Classes\Search as SearchClass;
use Nextico\Structure\Classes\Utils;
use Nextico\Structure\Models\Taxonomy as TaxonomyModel;
use Illuminate\Support\Facades\Request;
use System\Classes\CombineAssets;

class Chords extends SearchComponent
{
    public $viewType = 'chords';
    public $pageType = 'search';
    public $taxonomiesTree;

    public function componentDetails()
    {
        return [
          'name' => 'Chords Charts component',
          'description' => 'Allow users analyse overlapping of taxonomy topics'
        ];
    }


    public function init()
    {
        
    }

    public function onRun()
    {
        $jsAssets = [
            "~/plugins/nextico/structure/assets/js/search-form.js",
            "~/plugins/nextico/structure/assets/js/items-processing.js",
            "~/plugins/nextico/structure/assets/js/chords.js",
        ];
        $this->addJs(CombineAssets::combine($jsAssets, base_path()));

        $cssAssets = [
            "~/plugins/nextico/structure/assets/scss/charts.scss",
        ];
        $this->addCss(CombineAssets::combine($cssAssets, base_path()));

        $this->onSearch();
    }

    public function onSearch()
    {

        // when making ajax calls, sometimes the user variable is not available to the component
        // so we get the current user and assign it globally to the page;
        $this->page['user'] = Auth::getUser();

        $searchClass = new SearchClass();

        $reset = input('reset', false);

        $this->selectedSorting = isset($this->sortingOptions[input('sorting', '')]) ? input('sorting') : $this->selectedSorting;
        list($sortingType, $sortingDirection) = explode('_', $this->selectedSorting);

        if($reset) {
            // keep only the query if we reset the filters
            $inputParams = [
                'query' => input('query')
            ];
        }
        else {
            $inputParams = input();
        }

        //used by the sidebar filters
        $this->page['taxonomiesTree'] = $this->taxonomiesTree = TaxonomyModel::getTaxonomyTree();
        
        $selectedInputTaxonomies = isset($inputParams['taxonomies']) ? $inputParams['taxonomies'] : [];

        if($selectedInputTaxonomies) {
            $selectedTaxonomies = TaxonomyModel::whereIn('id', $selectedInputTaxonomies)->select('id', 'title')->get()->pluck('title', 'id')->toArray();

            $inputParams['selectedTaxonomies'] = $selectedTaxonomies;

            $result = $searchClass->getChordsResults($inputParams);
            $aggregations = array_get($result, 'aggregations.interactions.buckets', []);
            $chordsProcessedData = $this->processChordsAggregations($aggregations, $selectedTaxonomies);
            $this->page['chordsProcessedData'] = $chordsProcessedData;

            $this->page['query'] = isset($inputParams['query']) ? $inputParams['query'] : '';
            $this->page['inputParams'] = $inputParams;

            // for elasticsearch v7+ $result['hits']['total'] is array and total is found in value key
            if (is_array($result['hits']['total'])) {
                $this->page['totalResults'] = $result['hits']['total']['value'];
            }
            else {
                $this->page['totalResults'] = $result['hits']['total'];
            }
        }



        if (Request::ajax()) {
            return [
                '#charts-holder'    => $this->renderPartial('@_' . $this->viewType . '-view'),
                '#sidebar-form-holder' => $this->renderPartial('@_search-form'),
                '.side-button-holder'    => $this->renderPartial('@_side-buttons'),
                '.stats-bar-holder'    => $this->renderPartial('@_stats-bar'),
            ];
        }
        

    }

    public function processChordsAggregations($aggregations = [], $selectedTaxonomies = []) 
    {
        $chordsData = [];
        $rawChrodsData = collect($aggregations)->filter(function($item) {
            return strpos($item['key'], '&') !== false;
        })->toArray();


        foreach($rawChrodsData as $groupItem) {
            list($left, $right) = explode('&', $groupItem['key']);
            if(isset($selectedTaxonomies[$left]) && isset($selectedTaxonomies[$right])) {
                $chordsData[] = [
                    'from' => $selectedTaxonomies[$left], 
                    'to' => $selectedTaxonomies[$right], 
                    'value' => $groupItem['doc_count'],
                ];
            }
            
        }
        return [
            'rawChrodsData' => $rawChrodsData, 
            'chordsData' => $chordsData,
        ]; 
    }

}