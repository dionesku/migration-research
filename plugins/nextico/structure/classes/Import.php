<?php

namespace Nextico\Structure\Classes;

use Config;
use DB;
use Illuminate\Support\Facades\Request;
use Nextico\Structure\Models\ItemBase as ItemBaseModel;
use Nextico\Structure\Models\Taxonomy as TaxonomyModel;
use Nextico\Elasticsearch\Classes\EsItems;
use Nextico\Structure\Components\TaxonomiesList;

class Import
{

    /**
     * Bulk update items from mysql db to elasticsearch db
     * 
     * @param array|null $itemIds Array of IDs; if set, the limit param will be set to this array length 
     * @param int|null $limit Limit the number of processed items 
     * @param object $bar Progress bar for command line 
     * @return int number of items updated 
     */
    public static function bulkUpdateItemsES($itemIds = [], $limit = null, $skip = 0, &$bar = null, $whereConditions = [])
    {
        $frontTypes = ItemBaseModel::getTypesFrontend()->pluck('id');

        $esItemsBulkIndex = Config::get('nextico.structure::current_items_bulk_index_name');
        $esItemsBulkType = Config::get('nextico.structure::current_items_type_name');
        $esItemsBulk = EsItems::instance($esItemsBulkIndex, $esItemsBulkType);

        DB::connection()->enableQueryLog();

        $baseQuery = DB::table('nextico_structure_items AS nsi')
            ->select('nsi.id')
            ->whereIn('nsi.type', $frontTypes);

        if (!empty($whereConditions)) {
            $baseQuery->where($whereConditions);
        }

        if (!empty($itemIds)) {
            $baseQuery->whereIn('nsi.id', $itemIds);
            $limit = count($itemIds);
        } else {
            // if we have a skip set, it doesn't work with the chunk logic, so we need to find the corresponding max ID 
            // and then add a condition to the baseQuery based on it 
            if ($skip) {
                $maxId = DB::table('nextico_structure_items AS nsi')
                    ->select('nsi.id')
                    ->whereIn('nsi.type', $frontTypes)
                    ->orderBy('nsi.id', 'ASC')->skip($skip - 1)->limit(1)->value('id');

                $baseQuery->where('nsi.id', '>', $maxId);
            }
        }

        $baseQuery->orderBy('nsi.id', 'ASC');

        if ($limit > 0) {
            $total = min($limit, $baseQuery->count());
        } else {
            $total = $baseQuery->count();
        }

        $queries = DB::getQueryLog();
        //dd($total, $queries); 

        if ($total == 0) {
            return 0;
        }

        $chunkSize = min($total, 500);

        $count = 0;

        if ($bar) {
            $bar->start($total);
        }

        $baseQuery->chunk($chunkSize, function ($itemsSourceIds) use (&$count, &$bar, $esItemsBulkIndex, $esItemsBulkType, $esItemsBulk, $total) {

            $itemIds = $itemsSourceIds->pluck('id')->toArray();


            // get the actual items
            $items = DB::table('nextico_structure_items AS nsi')
                ->leftJoin('nextico_structure_items_index_data AS nsiid', 'nsi.doi', '=', 'nsiid.item_doi')
                ->select('nsi.*', 'nsiid.extracted_abstract')
                ->whereIn('nsi.id', $itemIds)
                ->get();


            $parentIds = array_unique($items->pluck('parent_id')->toArray());
            $publisherIds = array_unique($items->pluck('publisher_id')->toArray());

            if (empty($itemIds)) {
                return false;
            }

            // get the parent items 
            $parents = DB::table('nextico_structure_items AS nsi')
                ->whereIn('id', $parentIds)
                ->get()
                ->keyBy('id')->toArray();

            // get the publishers 
            $publishers = DB::table('nextico_structure_entities AS nse')
                ->whereIn('id', $publisherIds)
                ->get()
                ->keyBy('id')->toArray();

            // get the authors 
            $authorsData = DB::table('nextico_structure_entities AS nse')
                ->join('nextico_structure_entity_item AS nsei', 'nse.id', '=', 'nsei.entity_id')
                ->select('nse.*', 'nsei.entity_id AS pivot_entity_id', 'nsei.item_id AS pivot_item_id', 'nsei.entity_role AS pivot_entity_role')
                ->whereIn('nsei.item_id', $itemIds)
                ->get();

            // get the taxonomyIds data 
            $itemsTaxonomyData = DB::table('nextico_structure_item_taxonomy AS nsit')
                ->select('nsit.*')
                ->whereIn('nsit.item_id', $itemIds)
                ->get()
                ->groupBy('item_id')
                ->toArray();

            // get the keywords 
            $itemsKeywordsData = DB::table('nextico_structure_item_keyword AS nsik')
                ->join('nextico_structure_keywords AS nsk', 'nsik.keyword_id', '=', 'nsk.id')
                ->select('nsik.*', 'nsk.title as keyword')
                ->whereIn('nsik.item_id', $itemIds)
                ->get()
                ->groupBy('item_id')
                ->map(function ($itemKeywords) {
                    return $itemKeywords->pluck('keyword')->toArray();
                })
                ->toArray();

            $bulkItems = [];

            foreach ($items as $item) {
                $itemId = $item->id;
                $parentId = $item->parent_id;
                $publisherId = $item->publisher_id;

                // force layer_1 for items that were manually submitted 
                // since it's supposed these SHOULD be in the database 
                if ($item->manual_submission) {
                    $item->layer_1 = 1;
                }

                $item = (array)$item;

                // process authors 
                $itemAuthors = $authorsData->where('pivot_item_id', $itemId);
                $authors = [];
                $authors_names = [];

                if (!empty($itemAuthors)) {
                    foreach ($itemAuthors as $k => $author) {
                        $author = (array)$author;
                        $author = array_intersect_key($author, array_flip(['id', 'type', 'first_name', 'last_name', 'organisation_name', 'pivot_entity_id', 'pivot_item_id', 'pivot_entity_role']));
                        $authors[] = $author;

                        $authors_names[] = $author['first_name'] . ' ' . $author['last_name'];
                        $authors_names[] = $author['last_name'] . ' ' . $author['first_name'];
                    }
                }

                //$item['_authors'] = $_authors;
                $item['authors'] = $authors;
                $item['authors_names'] = $authors_names;

                // add the parent 
                $parent = isset($parents[$parentId]) ? (array)$parents[$parentId] : [];
                $parent = array_intersect_key($parent, array_flip(['id', 'type', 'title']));
                $item['parent'] = $parent;

                // add the publisher 
                $publisher = isset($publishers[$publisherId]) ? (array)$publishers[$publisherId] : [];
                $publisher = array_intersect_key($publisher, array_flip(['id', 'organisation_name']));
                $item['publisher'] = $publisher;

                // add the taxonomy ids 
                $taxonomyIds = [];
                if (isset($itemsTaxonomyData[$item['id']])) {
                    foreach ($itemsTaxonomyData[$item['id']] as $itemTaxonomyPivot) {
                        $taxonomyIds[] = $itemTaxonomyPivot->taxonomy_id;
                    }
                }
                $item['taxonomy_ids'] = $taxonomyIds;

                // add the keywords
                $item['keywords'] = array_get($itemsKeywordsData, $item['id'], []);

                $bulkItems[] = $item;

                if ($bar) {
                    $bar->advance();
                }
                $count++;


                if ($count >= $total) {
                    break;
                }
            }

            foreach ($bulkItems as $bulkItem) {
                $bulkParams['body'][] = [
                    'index' => [
                        '_index' => $esItemsBulkIndex,
                        '_type' => $esItemsBulkType,
                        '_id' => $bulkItem['id'],
                    ]
                ];

                $bulkParams['body'][] = $bulkItem;
            }

            $responses = $esItemsBulk->esClient->bulk($bulkParams);

            if ($count >= $total) {
                return false;
            }
        });

        //$queries = DB::getQueryLog();

        return $count;
    }

    /**
     * Got through all items from nextico_structure_items that have DOI non empty 
     * and bulk update the coresponding items in ElasticSearch 
     */
    public static function syncDoisFromDbToEs(&$bar = null, $fromUpdatedAt = null)
    {
        $esItemsBulkIndex = Config::get('nextico.structure::current_items_bulk_index_name');
        $esItemsBulkType = Config::get('nextico.structure::current_items_type_name');
        $esItemsBulk = EsItems::instance($esItemsBulkIndex, $esItemsBulkType);

        $count = 0;

        $baseQuery = DB::table('nextico_structure_items')->whereNotNull('doi')
            ->where('doi', '<>', '')
            //->where('id', 464840)
            ->select('id', 'doi')
            ->orderBy('id');

        if ($fromUpdatedAt) {
            $baseQuery->where('created_at', '>=', $fromUpdatedAt);
        }

        $total = $baseQuery->count();
        $chunkSize = min($total, 1000);

        if (!empty($bar)) {
            $bar->start($total);
        }

        $baseQuery->chunk($chunkSize, function ($items) use (&$count, &$bar, $esItemsBulkIndex, $esItemsBulkType, $esItemsBulk, $total) {

            $itemsData = $items->pluck('doi', 'id')->toArray();
            $bulkParams = [];

            //dd($itemsData); 

            foreach ($itemsData as $id => $doi) {
                $bulkParams['body'][] = [
                    'update' => [
                        '_index' => $esItemsBulkIndex,
                        '_type' => $esItemsBulkType,
                        '_id' => $id,
                    ]
                ];

                $bulkParams['body'][] = [
                    'doc' => [
                        'doi' => $doi,
                    ]
                ];

                if ($bar) {
                    $bar->advance();
                }
                $count++;

                if ($count >= $total) {
                    break;
                }
            }

            try {
                $responses = $esItemsBulk->esClient->bulk($bulkParams);
            } catch (\Elasticsearch\Common\Exceptions\BadRequest400Exception $ex) {
                dd($ex->getMessage());
            } catch (\Exception $ex) {
                //dd(get_class($ex));
                dd($ex->getMessage());
            }

            if ($count >= $total) {
                return false;
            }
        });

        return $count;
    }
}
