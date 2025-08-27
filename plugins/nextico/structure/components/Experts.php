<?php

namespace Nextico\Structure\Components;

use Config;
use DB;
use Illuminate\Support\Facades\Log;
use October\Rain\Database\Collection;
use Nextico\Elasticsearch\Classes\EsItems;
use Nextico\Structure\Models\Expert as ExpertModel;
use Nextico\Structure\Models\Taxonomy as TaxonomyModel;
use Nextico\Structure\Classes\ItemsComponentBase;
use Nextico\Structure\Classes\Search as SearchClass;
use Nextico\Structure\Models\ItemBase;
use System\Classes\CombineAssets;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Redirect;
use Nextico\Structure\Classes\Taxonomies as TaxonomiesClass;


class Experts extends ItemsComponentBase
{
    public $expert;
    public $viewType = 'list';
    public $esClient;
    public $organisationTypes;
    public $expert_countries;
    public $roleTypes;

    public $sortingOptions = [
        'firstNameAsc' => 'first name',
        'lastNameAsc' => 'last name',
    ];
    public $selectedSorting = 'firstNameAsc';

    public $taxonomiesTree;
    public $expertCountries;
    public $tabs = [
        'expertise' => [
            'title' => 'Expertise',
            'onlyCurrentUser' => false,
        ],
        'roles' => [
            'title' => 'Roles',
            'onlyCurrentUser' => false,
        ],
        'research' => [
            'title' => 'Research',
            'onlyCurrentUser' => false,
        ],
        'suggested-research' => [
            'title' => 'Suggested Research',
            'onlyCurrentUser' => false,
        ],
    ];
    public $activeTab = 'expertise';

    public $esClaimedItemsWithoutTaxonomies = [];

    public function componentDetails()
    {
        return [
            'name' => 'Experts component',
            'description' => 'Allow users to browse and view details of expert profiles'
        ];
    }

    /**
     * Component core function to define components properties available for admins to set
     * @return array
     */
    public function defineProperties()
    {
        return [

            'slug' => [
                'title'             => 'Expert Slug',
                'description'       => 'Select slug to find and display an expert profile',
                'type'              => 'text',
                'required'          => false,
                'default'           => '',
            ],
            'id' => [
                'title'             => 'Expert ID',
                'description'       => 'Select an id to display the details page and items list for that Expert',
                'type'              => 'text',
                'required'          => false,
                'default'           => '',
            ],
            'perPage' => [
                'title'             => 'Experts per page',
                'description'       => 'Select the number of experts to show per page',
                'type'              => 'dropdown',
                'required'          => true,
                'default'           => 20,
            ],
        ];
    }

    public function getPerPageOptions()
    {
        $options = array_combine([10, 20, 50, 100], [10, 20, 50, 100]);
        return $options;
    }

    public function init()
    {
        parent::init();

        $slug = $this->property('slug');
        $id = $this->property('id');

        if (is_numeric($slug)) {
            $expert = ExpertModel::find($slug);
            if (empty($expert)) {
                return \Response::make($this->controller->run('404'), 404);
            }
            header('Location: ' . $expert->profileUrl, 301);
            exit();
        } elseif (!empty($id)) {
            $expert = ExpertModel::find($id);
            if (empty($expert) || $slug != str_slug($expert->full_name)) {
                return \Response::make($this->controller->run('404'), 404);
            }
        }

        $this->organisationTypes = ExpertModel::getRoleOrganisationTypeOptions();

        // expert detail page 
        if (!empty($id)) {
            $this->initExpertProfile($id);
        }
    }

    public function onRun()
    {
        parent::onRun();

        $this->setActiveTab();

        $id = $this->property('id');
        $this->roleTypes = Config::get('nextico.structure::experts.expert_organisation_types', []);

        if ($id) {

            if (empty($this->expert)) {
                $this->initExpertProfile();
            }

            if (!empty($this->expert)) {

                $jsAssets = [
                    "~/plugins/nextico/structure/assets/js/items-processing.js",
                    "~/plugins/nextico/structure/assets/js/expert-detail-page.js",
                ];
                $this->addJs(CombineAssets::combine($jsAssets, base_path()));
                $expert = $this->expert;
                // dd($expert->toArray()); 
                $this->page['expert'] = $expert;
                $this->page['meta_title'] = $expert->full_name . ' Expert Profile';

                $this->page['expertTaxonomyIds'] = $expertTaxonomyIds = $expert->taxonomies->pluck('id')->toArray();
                $this->page['expertTaxonomyTree'] = TaxonomyModel::highlightActiveTaxonomyTreeIds($expertTaxonomyIds, true);

                $this->processUserResearch();
            } else {
                return \Response::make($this->controller->run('404'), 404);
            }
        } else {

            $jsAssets = [
                "~/plugins/nextico/structure/assets/js/experts-page.js",
            ];
            $this->addJs(CombineAssets::combine($jsAssets, base_path()));

            $size = $this->getPageSize();
            $page = $this->getCurrentPage();
            $skip = ($page - 1) * $size;

            $this->page['resultsStart'] = ($page - 1) * $size + 1;

            // used by the sidebar filters
            $this->page['taxonomiesTree'] = $this->taxonomiesTree = TaxonomyModel::getTaxonomyTree();

            $baseQuery = ExpertModel::isExpert()
                ->local()
                ->public()
                ->with('avatar')
                ->alphabetical();

            $this->page['totalResults'] = $baseQuery->count();

            $this->page['experts'] = $baseQuery->limit($size)
                ->skip($skip)
                ->get();

            // dd($size, $page, $skip, $this->page['totalResults']);

            // get all the experts where we have meta_data so we can extract the list of countries for the location filter 
            $expertsWithMetadata = ExpertModel::select('meta_data')
                ->whereNotNull('meta_data')
                ->where('meta_data', '<>', '')
                ->isExpert()
                ->local()
                ->public()
                ->get();
            $this->page['expert_countries'] = $this->expert_countries = $this->getExpertCountriesFromRoles($expertsWithMetadata);
            $this->page['configCountries'] = Config::get('nextico.structure::countries');

            $paginator = new LengthAwarePaginator([], $this->page['totalResults'], $size, $page, []);
            $paginator->setPath('/experts');
            $this->page['paginator'] = $paginator;
        }
    }

    /**
     * Iterate through all local public experts and get all the distinct countries from their roles 
     * to use for the Country filter 
     */
    protected function getExpertCountriesFromRoles($experts)
    {
        $countries = [];

        foreach ($experts as $expert) {
            if (isset($expert->meta_data['roles']) && !empty($expert->meta_data['roles'])) {
                foreach ($expert->meta_data['roles'] as $kk => $vv) {
                    $country = trim($vv['country']);
                    if (!empty($country)) {
                        $country = ucwords(mb_strtolower($country));
                        $countries[$country] = $country;
                        if (stripos($country, 'Italia') === true) {
                            dd($expert->toArray());
                        }
                    }
                }
            }
        }
        sort($countries);
        $countries = array_combine($countries, $countries);

        return $countries;
    }

    /**
     * Get suggested items by author name variations
     */
    public function getSuggestedItems($claimedItemIds = [])
    {
        // get suggested items 
        $searchClass = new SearchClass([
            'indexName' => 'items'
        ]);

        // cleanup the expert name and generate variations of 2-word combinations
        // to be used in searching for experts articles 

        $fullName = $this->cleanQueryString($this->expert->full_name);

        $nameParts = explode(' ', $fullName);
        $queryParts = [];
        foreach ($nameParts as $k => $v) {
            $v = trim($v);
            if (mb_strlen($v) > 2) {
                $queryParts[$v] = $v;
            }
        }

        $nameVariations = [];

        foreach ($queryParts as $k => $v) {
            foreach ($queryParts as $kk => $vv) {
                if ($v == $vv) {
                    continue;
                }
                $nameVariations[] = '"' . $v . ' ' . $vv . '"';
            }
        }

        $inputParams = [
            'query' => implode(' ', $nameVariations) // doesn't work yet
        ];

        $inputParams['debug'] = false;

        $result = $searchClass->getAdvancedSearchResults($inputParams, 1, 100, ['authors_names^20']);
        $suggestedItems = collect($result['hits']['hits'])->filter(function ($item) use ($claimedItemIds) {
            return !in_array($item['_id'], $claimedItemIds);
        });

        // only return items that are also in the DB 
        $suggestedItemsIds = $suggestedItems->pluck('_id')->toArray();

        if (!empty($suggestedItemsIds)) {
            $dbItemIds = ItemBase::whereIn('id', $suggestedItemsIds)->get()->pluck('id')->toArray();
            $suggestedItems = $suggestedItems->filter(function ($item) use ($dbItemIds) {
                return in_array($item['_id'], $dbItemIds);
            });
        }

        return $suggestedItems;
    }

    public function cleanQueryString($query)
    {
        // clean the query 
        mb_regex_encoding("UTF-8");
        //regex could also be \W
        $query = mb_ereg_replace('[^\w]', ' ', $query);
        $query = mb_ereg_replace('\s+', ' ', $query);

        return $query;
    }

    public function onSearch()
    {

        // store the expert IDs that match various types of filters, 
        // then intersect the resulting arrays to get the ones that match all filters 
        $taxonomyExpertIds = null;
        $queryExpertIds = null;
        $countriesQueryExpertIds = null;

        $size = $this->getPageSize();
        $page = $this->getCurrentPage();
        $skip = ($page - 1) * $size;

        $this->page['resultsStart'] = ($page - 1) * $size + 1;

        $this->selectedSorting = isset($this->sortingOptions[input('sorting', '')]) ? input('sorting') : $this->selectedSorting;

        // DB::connection()->enableQueryLog();

        // check for submitted taxonomyIds 
        $taxonomyIds = input('taxonomies', []);
        if (!empty($taxonomyIds)) {
            $taxonomiesCount = count($taxonomyIds);
            $taxonomyQueryValues = array_merge($taxonomyIds, [$taxonomiesCount]); // the taxonomiesCount at the end of the query values 

            $taxonomyData = DB::select('select expert_id, count(*) cnt from nextico_structure_expert_taxonomy where taxonomy_id in (' . implode(', ', array_fill(0, count($taxonomyIds), '?')) . ') group by expert_id having cnt = ?', $taxonomyQueryValues);
            $taxonomyExpertIds = (new Collection($taxonomyData))->pluck('expert_id')->toArray();
            //$queries = DB::getQueryLog();
        }

        // check for a query by expert name 
        $query = trim(input('query', ''));
        if (!empty($query)) {

            $whereArray = [];
            $query = $this->cleanQueryString($query);

            $queryArray = explode(' ', $query);

            foreach ($queryArray as $k => $v) {
                $queryArray[$k] = '%' . trim($v) . '%';
                $whereArray[] = 'concat_ws(" ", first_name, middle_name, last_name) LIKE ?';
            }
            $queryData = DB::select('select id from nextico_structure_experts where ' . implode(' and ', $whereArray), $queryArray);
            $queryExpertIds = (new Collection($queryData))->pluck('id')->toArray();
        }

        // check for submitted countries  
        $countries = input('countries', []);
        if (!empty($countries)) {

            $queryArray = [];
            $whereArray = [];

            foreach ($countries as $k => $v) {
                $queryArray[$k] = '%"' . trim($v) . '"%';
                $whereArray[] = 'meta_data LIKE ?';
            }

            $countriesQueryData = DB::select('select id from nextico_structure_experts where ' . implode(' or ', $whereArray), $queryArray);
            $countriesQueryExpertIds = (new Collection($countriesQueryData))->pluck('id')->toArray();
        }

        $matchedExpertIds = null;

        if (is_array($taxonomyExpertIds)) {
            $matchedExpertIds = $taxonomyExpertIds;
        }
        if (is_array($queryExpertIds)) {
            $matchedExpertIds = is_array($matchedExpertIds) ? array_intersect($matchedExpertIds, $queryExpertIds) : $queryExpertIds;
        }
        if (is_array($countriesQueryExpertIds)) {
            $matchedExpertIds = is_array($matchedExpertIds) ? array_intersect($matchedExpertIds, $countriesQueryExpertIds) : $countriesQueryExpertIds;
        }

        $baseQuery = ExpertModel::isExpert()
            ->local()
            ->public()
            ->with('avatar')
            ->{$this->selectedSorting}();

        if (is_array($matchedExpertIds)) {
            $baseQuery->whereIn('id', $matchedExpertIds);
        }

        // filter by organisation types on each expert roles 
        $selectedOrganisationTypes = input('organisation_types', []);
        $selectedOrganisationTypes = array_intersect($selectedOrganisationTypes, array_keys($this->organisationTypes));

        if (!empty($selectedOrganisationTypes)) {
            $baseQuery->where(function ($query) use ($selectedOrganisationTypes) {
                $x = 1;
                foreach ($selectedOrganisationTypes as $k) {
                    if ($x == 1) {
                        $query->where('meta_data', 'like', '%"type":"' . $k . '"%');
                    } else {
                        $query->orWhere('meta_data', 'like', '%"type":"' . $k . '"%');
                    }
                    $x++;
                }
            });
        }

        $this->page['totalResults'] = $baseQuery->count();

        $this->page['experts'] = $baseQuery->limit($size)
            ->skip($skip)
            ->get();

        // $queries = DB::getQueryLog();
        // dd($queries);

        $paginator = new LengthAwarePaginator([], $this->page['totalResults'], $size, $page, []);
        $paginator->setPath('/experts');
        $this->page['paginator'] = $paginator;

        return [
            '#search-results-holder' => $this->renderPartial('@_list-view'),
            '.stats-bar-holder' => $this->renderPartial('@_stats-bar'),
        ];
    }

    public function onItemClaim($callback = null)
    {
        $this->initExpertProfile();
        return parent::onItemClaim('afterItemClaimProcessed');
    }

    public function onItemUnClaim($callback = null)
    {
        $this->initExpertProfile();
        return parent::onItemUnClaim('afterItemClaimProcessed');
    }

    public function afterItemClaimProcessed()
    {
        $this->processUserResearch();
        return [
            '#expert-research-holder' => $this->renderPartial('@partials/_research-inner'),
            '#expert-profile-suggested-research-holder' => $this->renderPartial('@partials/_suggested-research-inner'),
        ];
    }

    public function processUserResearch()
    {
        if (!empty($this->expert)) {

            $searchClass = new SearchClass([
                'indexName' => 'items'
            ]);

            $claimedItemIds = $this->expert->items()->with('taxonomies')->get()->pluck('id')->toArray();
            $esClaimedItems = $searchClass->searchByIds($claimedItemIds, 1, 1000, 'year', 'desc');

            $this->page['userItems'] = $this->page['claimedItems'] = $claimedItems = collect(array_get($esClaimedItems, 'hits.hits'))->keyBy('_id')->toArray();

            // get suggested items by author name variations, it this is the current user profile 
            // update on 2024-08-15: always show suggested items
            if (true || $this->page['isCurrentUserProfile']) {

                // find the ES items that don't have taxonomies yet 
                $this->page['esClaimedItemsWithoutTaxonomies'] = $this->esClaimedItemsWithoutTaxonomies = collect($claimedItems)->filter(function ($item) {
                    return !array_get($item, '_source.taxonomy_ids', null);
                })->pluck('_source.id')->toArray();

                // get the suggested items for the current user 
                $this->page['suggestedItems'] = $this->getSuggestedItems($claimedItemIds);
            }
        }
    }

    public function onApplyAutomaticTaxonomyOwnItems()
    {

        // update _cluster max_compilations_rate to a high value 
        // so the script doesn't crash when executing 400+ taxonomisations at once 
        $params = [
            'body' => [
                "transient" => [
                    "script" => [
                        "max_compilations_rate" => "2000/1m"
                    ],
                ]
            ],
        ];

        try {
            $esClient = EsItems::instance()->esClient;
            $result = $esClient->cluster()->putSettings($params);
        } catch (\Exception $ex) {
            Log::error($ex->getMessage());
            return false;
        }

        $this->initExpertProfile();
        $this->processUserResearch();
        
        /**
         * Commenting this out since executing this real-time from the frontend ORCID modal takes "forever" and the user feels like the app crashed 
         * We update the taxonomies bulk via regular cron 
         */
        /** 
        $esClaimedItemsWithoutTaxonomies = $this->esClaimedItemsWithoutTaxonomies;

        if (!empty($esClaimedItemsWithoutTaxonomies)) {
            $filters[] = [
                'ids' => [
                    'values' => $esClaimedItemsWithoutTaxonomies,
                ],
            ];

            try {
                return TaxonomiesClass::bulkUpdateItemsTaxonomies([], $filters, false);
            } catch (\Exception $ex) {
                trace_log($ex->getMessage());
                return false;
            }
        }
        /** */
    }

    protected function setActiveTab()
    {
        $inputActiveTab = input('tab', 'expertise');
        $activeTab = isset($this->tabs[$inputActiveTab]) ? $inputActiveTab : 'expertise';
        $this->activeTab = $activeTab;
    }
}
