<?php namespace Nextico\Structure\Components;

use Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Input;
use Nextico\Structure\Classes\TaxonomyExport;
use October\Rain\Database\Collection;
use Nextico\Structure\Classes\ItemsComponentBase;
use Nextico\Elasticsearch\Classes\EsItems;
use Nextico\Structure\Classes\Search as SearchClass;
use Nextico\Structure\Classes\SearchExport as SearchExportClass;
// use Nextico\Structure\Models\Taxonomy as TaxonomyModel;
// use Nextico\Structure\Models\IntegrationTaxonomy as IntegrationTaxonomyModel;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Request;
use System\Classes\CombineAssets;
use SystemException;
use Storage;

// registered in Plugin::boot() first
use Maatwebsite\Excel\Facades\Excel;


class Search extends ItemsComponentBase
{
    public $viewType = 'list';
    public $pageType = 'search';
    public $esClient;
    public $taxonomiesTree;
    public $selectedTaxonomy;
    public $inpageTitle = 'Research';
    public $sortingOptions = [
        'relevance_desc' => 'relevance',
        'citations_desc' => 'citations',

        // disabled title sorting temporary because the titles starting with various types of quotes sque the results
        // 'title_asc' => 'title asc.',
        // 'title_desc' => 'title desc.',

        'date_desc' => 'date desc.',
        'date_asc' => 'date asc.',
    ];
    public $selectedSorting = 'relevance_desc';
    public $chartTabPersistor = 'stats-years';
    public $showOnlyStats = false;

    public function componentDetails()
    {
        return [
          'name' => 'Search component',
          'description' => 'Allow users to search ES and display a list of matching items from'
        ];
    }

    /**
     * Component core function to define components properties available for admins to set
     * @return array
     */
    public function defineProperties()
    {
        return [
            'taxonomy_id' => [
                'title' => 'Taxonomy ID',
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
            'perPage' => [
                'title' => 'Items per page',
                'description' => 'Select the number of items to show per page',
                'type' => 'dropdown',
                'required' => true,
                'default' => 500,
            ],
            'esIndex' => [
                'title' => 'ES Index',
                'description' => 'Select between Layer 1 Items and All Items',
                'type' => 'dropdown',
                'options' => [
                    'items' => 'Layer 1 Items',
                    'items_bulk' => 'All Items',
                ],
                'default' => 'items',
            ],
            'hideFilters' => [
                'title' => 'Hide filters',
                'description' => 'List of filters to hide', 
                'type' => 'set', 
                'default' => [],
            ],
            'showOnlyStats' => [
                'title' => 'Show only stats',
                'description' => 'Select if we want to display only the stats panel',
                'type' => 'checkbox',
                'required' => false,
                'default' => 0,
            ],
        ];
    }

    public function getModelClassOptions() {
        return [
            'Nextico\\Structure\\Models\\Taxonomy' => 'Migration Research',
            'Nextico\\Structure\\Models\\IntegrationTaxonomy' => 'Integration Practices',
        ];
    }

    public function getHideFiltersOptions() 
    {
        return [
            'itemType' => 'Item Type', 
            'years' => 'Years', 
            'languages' => 'Languages', 
            'taxonomy' => 'Taxonomy', 
            'publications' => 'Publications', 
            'publishers' => 'Publishers', 
        ];
    }

    public function getPerPageOptions() {
        $options = array_combine(range(10, 100, 10), range(10, 100, 10));
        $options[500] = 500;
        return $options;
    }

    public function init()
    {
        parent::init();

        $taxonomyId = $this->property('taxonomy_id');
        $this->showOnlyStats = $this->property('showOnlyStats', 0);

        if($taxonomyId) {

            if(is_numeric($taxonomyId)) {
                // $taxonomy = TaxonomyModel::where('id', $taxonomyId)->first();
                $taxonomy = $this->property('modelClass')::where('id', $taxonomyId)->first();

                if(!empty($taxonomy)) {
                    header('Location: ' . $taxonomy->taxonomy_url);
                    exit();
                }
            }
            else {
                // $taxonomy = TaxonomyModel::where('slug', $taxonomyId)->first();
                $taxonomy = $this->property('modelClass')::where('slug', $taxonomyId)->first();
            }

            if(empty($taxonomy)) {
                return \Response::make($this->controller->run('404'), 404);
            }

            $this->page['pageType'] = $this->pageType = 'taxonomy';
            $this->page['selectedTaxonomy'] = $this->selectedTaxonomy = $taxonomy;
        }

        if(get('show_score')) {
            $this->page['show_score'] = true;
        }

        $this->page['user'] = $user = Auth::getUser();
        if($user) {
            $this->page['userItems'] = $user->getUserItems();
            $this->page['userCanClaimItems'] = $user->canClaimItems();
            $this->page['userCanEditItems'] = $user->canEditItems();
            $this->page['userCanDeleteItems'] = $user->canDeleteItems();
        }

    }

    public function onRun()
    {
        parent::onRun();

        $jsAssets = [
            "~/plugins/nextico/structure/assets/js/search-form.js",
            "~/plugins/nextico/structure/assets/js/items-processing.js",
            "~/plugins/nextico/structure/assets/js/charts.js",
        ];
        $this->addJs(CombineAssets::combine($jsAssets, base_path()));

        $cssAssets = [
            "~/plugins/nextico/structure/assets/scss/charts.scss"
        ];
        $this->addCss(CombineAssets::combine($cssAssets, base_path()));

        $this->inpageTitle = $this->property('esIndex') == 'items_bulk' ? 'Full' : 'Research';

        $this->onSearch();
    }

    public function onSearch()
    {

        // when making ajax calls, sometimes the user variable is not available to the component
        // so we get the current user and assign it globally to the page;
        $this->page['user'] = Auth::getUser();
        //dd($this->page['user']);

        $searchClass = new SearchClass([
            'indexName' => $this->property('esIndex')
        ]);

        $reset = input('reset', false);
        $export = input('export', false);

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

        //dd(input(), $inputParams);

        // store the full array in this var to use it in export if needed
        $selectedInputTaxonomies = isset($inputParams['taxonomies']) ? $inputParams['taxonomies'] : [];

        if($this->selectedTaxonomy) {
            $inputParams['selectedTaxonomyId'] = $this->selectedTaxonomy->id;

            // remove the current taxonomy from the taxonomies array
            if(isset($inputParams['taxonomies'])) {
                $selectedTaxonomyIndex = array_search($this->selectedTaxonomy->id, $inputParams['taxonomies']);
                unset($inputParams['taxonomies'][$selectedTaxonomyIndex]);
            }

        }

        //used by the sidebar filters
        // $this->page['taxonomiesTree'] = $this->taxonomiesTree = TaxonomyModel::getTaxonomyTree();
        $this->page['taxonomiesTree'] = $this->taxonomiesTree = $this->property('modelClass')::getTaxonomyTree();

        $this->viewType = $this->page['searchViewType'] = $this->showOnlyStats ? 'stats' : input('viewType', 'list');
        $this->esClient = EsItems::instance('items', 'item');

        $page = $this->getCurrentPage();
        $size = $this->getPageSize();

        //$result = $searchClass->getSearchResults($inputParams, $page, $size);
        $result = $searchClass->getAdvancedSearchResults($inputParams, $page, $size, null, $sortingType, $sortingDirection);

        $this->page['query'] = isset($inputParams['query']) ? $inputParams['query'] : '';
        $this->page['inputParams'] = $inputParams;

        //print_r($this->page['inputParams']); exit;
        // dd($result);

        $this->page['selectedYears'] = isset($inputParams['years']) ? $inputParams['years'] : [];
        // for elasticsearch v7+ $result['hits']['total'] is array and total is found in value key
        if (is_array($result['hits']['total'])) {
            $this->page['totalResults'] = $result['hits']['total']['value'];
        }
        else {
            $this->page['totalResults'] = $result['hits']['total'];
        }
        $this->page['perPage'] = $size;
        $this->page['resultsStart'] = ($page - 1) * $size + 1;
        $this->page['resultsEnd'] = min($page * $size, $this->page['totalResults']);
        $this->page['items'] = $result['hits']['hits'];
        $this->page['aggregations'] = $result['aggregations'];
        $this->page['isSearchList'] = true;

        // $searchClass->_dd($this->page['aggregations']);

        $this->page['types'] = $searchClass->getItemsContentTypes();
        $this->page['years'] = $searchClass->getItemsYears();
        $this->page['languages'] = $searchClass->getItemsLanguages();
        $this->page['publishers'] = $searchClass->getItemsPublishers();
        $this->page['publications'] = $searchClass->getItemsPublications();

        // CHARTS
        if (Input::has('chartsSelectedTab')) 
        {
            $this->chartTabPersistor = Input::get('chartsSelectedTab');
        }

        if ($this->param('chart_type'))
        {
            $this->chartTabPersistor = 'stats-' . $this->param('chart_type');
        }

        if ($this->viewType == 'stats') 
        {
            //Years Chart
            $this->page['chart_years'] = $this->generateYearsChart();

            //Document Types Chart
            $this->page['chart_documents'] = $this->generateDocumentTypesChart();

            //Publishers Chart
            $this->page['chart_publishers'] = $this->generatePublishersChart();

            //Geographical chart
            $this->page['chart_geography'] =$this->generateGeographyChart($selectedInputTaxonomies);

            //Taxonomies chart
            $this->page['chart_topics'] = $this->generateTaxonomiesChart();
        }

        /**
         * need to run
         *
         *  {
         *       "index" : {
         *          "max_result_window": 50000
         *       }
         *   }
         *  on ES /items/_settings
         *  to allow more than 10000 results
         */
        $paginator = new LengthAwarePaginator([], min($this->page['totalResults'], (50000 - $this->page['perPage'])), $this->property('perPage'), $page, []);
        $paginator->setPath('/search');
        $this->page['paginator'] = $paginator;

        // export the results as xlsx
        if($export) 
        {
            $exportInputParams = $this->page['inputParams'];

            //Utils::dd($exportInputParams);

            $selectedTypes = isset($exportInputParams['types']) ? array_intersect_key($this->page['types'], array_flip($exportInputParams['types'])) : [];
            $selectedYears = isset($exportInputParams['years']) ? array_intersect($this->page['years'], $exportInputParams['years']) : [];

            if(isset($exportInputParams['publishers'])) {
                $selectedPublishers = (new Collection($this->page['publishers']))->whereIn('key', $exportInputParams['publishers'])->pluck('name', 'key');
            }
            else {
                $selectedPublishers = [];
            }

            if(isset($exportInputParams['publications'])) {
                $selectedPublications = (new Collection($this->page['publications']))->whereIn('key', $exportInputParams['publications'])->pluck('name', 'key');
            }
            else {
                $selectedPublications = [];
            }

            if(isset($exportInputParams['taxonomies'])) {
                // $selectedTaxonomies = TaxonomyModel::whereIn('id', $selectedInputTaxonomies)->get()->pluck('title', 'id')->toArray();
                $selectedTaxonomies = $this->property('modelClass')::whereIn('id', $selectedInputTaxonomies)->get()->pluck('title', 'id')->toArray();
            }
            else {
                $selectedTaxonomies = [];
            }

            //Utils::dd($selectedPublications);

            // $taxonomiesTreeFlat = TaxonomyModel::all()->pluck('title', 'id')->toArray();
            $taxonomiesTreeFlat = $this->property('modelClass')::all()->pluck('title', 'id')->toArray();

            $aggregations = $this->page['aggregations'];
            krsort($aggregations['years']);


            $exportData = [
                'inputParams' => $exportInputParams,
                'types' => $this->page['types'],
                'years' => $this->page['years'],
                'publishers' => (new Collection($this->page['publishers']))->keyBy('key')->toArray(),
                'publications' => (new Collection($this->page['publications']))->keyBy('key')->toArray(),
                'aggregations' => $aggregations,
                'totalResults' => $this->page['totalResults'],
                'selectedTypes' => $selectedTypes,
                'selectedYears' => $selectedYears,
                'selectedPublishers' => $selectedPublishers,
                'selectedPublications' => $selectedPublications,
                'selectedTaxonomies' => $selectedTaxonomies,
                'taxonomiesTreeFlat' => $taxonomiesTreeFlat,
                // 'tree' => $taxonomyModel::getTaxonomyTree(true),
                'tree' => $this->property('modelClass')::getTaxonomyTree(true),
            ];

            // build the xlsx file
            $exportFilename = date('Ymd-His') . '-search-stats.xlsx';
            $searchExport = new SearchExportClass($exportData, 'search-stats');
            $exportContent = Excel::raw($searchExport, 'Xlsx');

            // save the file on disk
            Storage::disk('exports')->put($exportFilename, $exportContent);

            // get file URL
            $urlToFile = url("storage/exports/" . $exportFilename);

            // return redirect to the file url, to trigger the download
            return redirect($urlToFile);
        }

        if (Request::ajax()) 
        {
            return [
                '#search-results-holder' => $this->renderPartial('@_' . $this->viewType . '-view'),
                '.stats-bar-holder' => $this->renderPartial('@_stats-bar'),
                '#sidebar-form-holder' => $this->renderPartial('@_search-form'),
                '#charts-holder'    => $this->renderPartial('@_charts'),
                '.side-button-holder'    => $this->renderPartial('@_side-buttons'),
            ];
        }
    }

    public function getPageSize()
    {
        $size = $this->property('perPage');
        return $size;
    }

    public function getCurrentPage() {
        return intval(input('page', 1));
    }

    private function generateYearsChart() {
        $chartYearsArray = [];
        if(Input::has('years')) {
            foreach (input('years') as $year) {
                $chartYearsArray[] = [ 'year' => $year, 'number' => $this->page['aggregations']['years'][$year] ];
            }
        } else {
            foreach ($this->page['aggregations']['years'] as $year => $number) {
                $chartYearsArray[] = ['year' => $year, 'number' => $number];
            }
        }
        $years = array_column($chartYearsArray, 'year');
        array_multisort($years, SORT_DESC, $chartYearsArray);

        return $chartYearsArray;
    }

    private function generateDocumentTypesChart() {
        $chart_documents = [];
        if(Input::has('types')) {
            foreach (input('types') as $type) {
                $chart_documents[] = ['type' => $this->page['types'][$type], 'figure' => $this->page['aggregations']['types'][$type]];
            }
        } else {
            //dd($this->page['types'], $this->page['aggregations']['types']);
            foreach ($this->page['aggregations']['types'] as $type => $figure) {
                $chart_documents[] = ['type' => $this->page['types'][$type], 'figure' => $figure];
            }
        }

        //sorted the result on documentType alfabetically
        $docTypes  = array_column($chart_documents, 'type');
        array_multisort($docTypes, SORT_ASC, $chart_documents);
        return $chart_documents;
    }

    private function generatePublishersChart() {
        $publishers_mapping = array_combine(array_column($this->page['publishers'], 'key'), array_column($this->page['publishers'], 'name'));

        if(Input::has('publishers')) {
            $filtered = [];
            foreach (Input::get('publishers') as $selected) {
                $filtered[$selected] = $this->page['aggregations']['publishers'][$selected];
            }
        }

        $subjects = isset($filtered) ? $filtered : $this->page['aggregations']['publishers'];

        $chart_publishers = [];
        foreach ($subjects as $key => $figures) {
            if(array_key_exists($key, $publishers_mapping)) {
                $chart_publishers[] = ['name' => $publishers_mapping[$key], 'figure' => $figures];
            }
        }

        return $chart_publishers;
    }

    // ================
    private function generateGeographyChart($selectedInputTaxonomies) 
    {
        $countriesByCode = collect(array_values(Config::get('nextico.structure::countries-by-code')));

        // select * from `nextico_structure_taxonomies` where `category` = 2 and `title` = 'UN Countries' order by `sort_order` asc limit 1

        // $unCountriesTax = $this->property('modelClass')::where('title', 'UN Countries')->first();
        // $allChartCountries = $this->property('modelClass')::where('parent_id', $unCountriesTax->id)->get();

        $unCountriesTax = \Db::table('nextico_structure_taxonomies')->where('title', 'UN Countries')->first();
        $allChartCountries = \Db::table('nextico_structure_taxonomies')->where('parent_id', $unCountriesTax->id)->get();

        $intersection = $selectedInputTaxonomies ? $allChartCountries->whereIn('id', $selectedInputTaxonomies) : [];

        // this is a troublessome interogation, so emtpy($intersection) = false at the same time that $intersection->count() = 0,
        $countriesToBeShown = count($intersection) ? $intersection : $allChartCountries;
        $countriesArray = [];
        $countryStats = ['min' => 5000, 'max' => 1];

        foreach ($countriesToBeShown->pluck('title', 'id')->toArray() as $id => $country) {
            if(array_key_exists($id, $this->page['aggregations']['taxonomies'])) {

                $countryCode = $countriesByCode->firstWhere('name', $country);

                if(! $countryCode) {
                    $countryCode = $countriesByCode->firstWhere('alt', $country);
                }

                if($countryCode) {
                    $countriesArray[] = [
                        'id' => $countryCode['alpha2'],
                        'title' => $country,
                        'customData' => $this->page['aggregations']['taxonomies'][$id],
                    ];

                    $countryStats['min'] = 0; 
                    $countryStats['max'] = $this->page['aggregations']['taxonomies'][$id] > $countryStats['max'] ? $this->page['aggregations']['taxonomies'][$id] : $countryStats['max'];
                }


            }
        }

        $uniqueValuesCount = count(array_unique(array_column($countriesArray, 'customData')));

        switch(true) {
            case $uniqueValuesCount > 12:
                $divider = 5;
                break;
            case $uniqueValuesCount > 7:
                $divider = 4;
                break;
            case $uniqueValuesCount > 3:
                $divider = 3;
                break;
            default:
                $divider = 1;
        }

        $interval = $countryStats['max'] - $countryStats['min'] > 5 ? (int) round(($countryStats['max'] - $countryStats['min']) / $divider, 0) : 1;

        $ranges = [];
        for($i=0; $i < $divider; $i++) {
            $ranges[] = $countryStats['max'] - $interval * $i;
        }

        $colours = [ '#0044cc', '#0077cc', '#2299cc', '#55bbff', '#77ddff' ];

        $legendRanges = [];
        for($x=0; $x < count($ranges); $x++) {
            $bigValue = $ranges[$x];

            if($ranges[$x] == 0) { //the next iteration would be under 0
                break;
            }

            if($interval > 1) {

                $small = $x < (count($ranges) - 1) ? $ranges[$x+1] . "-" : "0-";

                $legendRanges[] = [
                    'name' => count($ranges) > 1 ? ($x ? $small . ($bigValue - 1) : $small . $bigValue) : $bigValue,
                    'fill'   => $colours[$x],
                ];

            } else {

                $legendRanges[] = [
                    'name' => count($ranges) > 1 && $x == (count($ranges) - 1) ? "0-$bigValue" : $bigValue,
                    'fill'   => $colours[$x],
                ];

            }
        }

        $result = array_map(function($item) use ($ranges, $colours, $interval){
            $first = true;
            foreach ($ranges as $key => $range) {
                if($first || $interval == 1) {
                    $compare = $range;
                }else{
                    $compare = $range - 1;
                }

                if($item['customData'] <= $compare) {
                    $item['colour'] = $colours[$key];
                }

                $first = false;
            }

            return $item;

        }, $countriesArray);

        return [
            'countries' => $result, 
            'legend' => $legendRanges,
            'home_zoom_level' => (!empty($this->param('chart_type')) ? 5 : 1),
            'home_geo_point_lon' => (!empty($this->param('chart_type')) ? 23 : 23),
            'home_geo_point_lat' => (!empty($this->param('chart_type')) ? 52 : 45),
        ];
    }

    private function generateTaxonomiesChart() {
        //code taken from TaxonomyExport class
        $firstTree = $this->property('modelClass')::getTaxonomyTree();

        $tree = [];
        foreach($firstTree[1] as $k => $v) {
                $tree[$k] = $v->toArray();
        }

        if($this->typeId && isset($tree[$this->typeId])) {
            $tree = [$this->typeId => $tree[$this->typeId]];
        }
        elseif($this->taxonomyId) {

            $taxonomyModel = $this->property('modelClass')::find($this->taxonomyId);

            if(!empty($taxonomyModel)) {
                $taxonomyExporterInstance = new TaxonomyExport(null, null, [
                    'modelClass' => $this->property('modelClass'),
                ]);
                $itemTree = $taxonomyExporterInstance->getTaxonomyParentsRecursiveTopBottom($taxonomyModel->toArray(), $this->taxonomyId);
                $typeId = $itemTree['type'];

                $tree = [
                    $typeId => [
                        $itemTree,
                    ],
                ];

            }
        }

        $taxonomyChildrenValues = $this->page['aggregations']['taxonomies'];
        $result = $this->populateTaxonomyChartBase($tree, $taxonomyChildrenValues);
        return $result;
    }

    private function populateTaxonomyChartBase($array, $valuesForChildren) {
        $result = [];

        foreach ($array as $level_one) {

            $child = [];
            foreach ($level_one['children'] as $level_two) {

                $nephew = [];
                foreach ($level_two['children'] as $level_three) {

                    $value = isset($valuesForChildren[$level_three['id']]) ? $valuesForChildren[$level_three['id']] : false;
                    if($value) {
                        $nephew[] = [
                            'name'  => $level_three['title'],
                            'size'  => $value
                        ];
                    }

                }

                if( ! empty($nephew)) {
                    $child[] = [
                        'name'  => $level_two['title'],
                        'children'  => $nephew
                    ];
                }

            }
            if( ! empty($child)) {
                $result[] = [
                    'name'    => $level_one['title'],
                    'children'    => $child
                ];
            }

        }
        return $result;
    }

}
