<?php

namespace Nextico\Structure\Components;

use Nextico\Structure\Components\Search as SearchComponent;
use Nextico\Structure\Classes\Search as SearchClass;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Nextico\Structure\Models\Expert as ExpertModel;

class ContentStats extends SearchComponent
{

    public $statsData;

    public function componentDetails()
    {
        return [
            'name' => 'Content Stats',
            'description' => 'Display a bar with content statistics'
        ];
    }


    public function onRun()
    {
        $forceRefresh = $this->param('forceRefresh');

        $statsData = Cache::get('statsData', []);
        // $statsDataTypes = Cache::get('statsDataTypes', []);

        if (empty($statsData) || $forceRefresh) {

            // get total items 
            $searchClass = new SearchClass(['indexName' => 'items_bulk']);
            $searchData = $searchClass->getAdvancedSearchResults([], 1, 0);
            $statsData['totalItems'] = $searchData['hits']['total'];

            $searchClass = new SearchClass(['indexName' => 'items']);
            $searchData = $searchClass->getAdvancedSearchResults([], 1, 0);
            $statsData['aggregations'] = $searchData['aggregations'];
            $statsData['totalItemsLayer1'] = $searchData['hits']['total'];

            $totalAbstracts = DB::select('select count(*) cnt 
    from nextico_structure_items nsi 
    where nsi.abstract is not null and nsi.abstract <> ""');

            $statsData['totalAbstracts'] = $totalAbstracts[0]->cnt;

            $statsData['totalExperts'] = ExpertModel::isExpert()->local()->public()->count();

            // $statsDataTypes = [
            //     'types' =>     $this->statsData['types'] = $searchClass->getItemsContentTypes(),
            //     'years' =>     $this->statsData['years'] = $searchClass->getItemsYears(),
            //     'publishers' =>     $this->statsData['publishers'] = $searchClass->getItemsPublishers(),
            //     'publications' =>     $this->statsData['publications'] = $searchClass->getItemsPublications(),
            // ];

            // $this->statsData['statsDataTypes'] = $statsDataTypes;

            Cache::forever('statsData', $statsData);
            // Cache::forever('statsDataTypes', $statsDataTypes);
        }
        
        $this->statsData['data'] = $statsData;
        // $this->statsData['statsDataTypes'] = $statsDataTypes;
    }
}
