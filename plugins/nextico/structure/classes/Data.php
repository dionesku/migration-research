<?php

namespace Nextico\Structure\Classes;

use Config;
use DB;
use Illuminate\Support\Facades\Request;
use Log;
use Nextico\Elasticsearch\Classes\EsItems;
use Nextico\Structure\Classes\Search as SearchClass;
use Nextico\Structure\Classes\Utils;
use October\Rain\Exception\ApplicationException;

class Data
{

    public static $esItems;

    public static function bulkUpdateItemsLayerOne($filters = [])
    {
        $esItemsBulkIndex = Config::get('nextico.structure::current_items_bulk_index_name');
        $esItemsBulkType = Config::get('nextico.structure::current_items_type_name');
        $esItemsBulk = EsItems::instance($esItemsBulkIndex, $esItemsBulkType);

        if (!self::$esItems) {
            self::$esItems = EsItems::instance($esItemsBulkIndex, $esItemsBulkType);
        }

        ////////////////////////////////////////////
        // remove layer_1 from current layer_1 items, that are not manually submitted 
        ////////////////////////////////////////////
        $updateRequest = [
            'index' => $esItemsBulkIndex,
            'type' => $esItemsBulkType,
            'body' => [
                'query' => [
                    'bool' => [
                        'must' => [
                            [
                                'terms' => [
                                    'layer_1' => [1],
                                ],
                            ],
                        ],
                        'must_not' => [
                            [
                                'terms' => [
                                    'manual_submission' => [1],
                                ],
                            ],
                        ],
                    ],
                ],
                'script' => 'ctx._source.layer_1 = 0',
            ],
            'conflicts' => 'proceed',
            'refresh' => true, // force the engine to wait for ES to aknowledge the update
        ];

        if (!empty($filters)) {
            $updateRequest['body']['query']['bool']['filter'] = $filters;
        }

        $results = self::$esItems->esClient->updateByQuery($updateRequest);

        if ($results['total'] != $results['updated']) {
            dd('Couldn\'t reset existing Layer 1 items', $results);
        }

        /////////////////////////////////////
        // set layer_1 for the matching items 
        /////////////////////////////////////
        $updateRequest = [
            'index' => $esItemsBulkIndex,
            'type' => $esItemsBulkType,
            'body' => [
                'query' => [
                    'bool' => [
                        'must' => [
                            'query_string' => [
                                'default_operator' => 'AND',
                                'query' => Utils::generateLayer1FiltersAdvanced(),
                                'fields' => [
                                    "title",
                                    "abstract",
                                    "extracted_abstract",
                                    "subtitle",
                                    "table_of_contents",
                                ],
                            ],
                        ],
                    ],
                ],
                'script' => 'ctx._source.layer_1 = 1',
            ],
            'conflicts' => 'proceed',
            'refresh' => true, // force the engine to wait for ES to aknowledge the update
        ];

        if (!empty($filters)) {
            $updateRequest['body']['query']['bool']['filter'] = $filters;
        }

        //die(json_encode($updateRequest, JSON_PRETTY_PRINT));

        $results = self::$esItems->esClient->updateByQuery($updateRequest);

        if ($results['total'] != $results['updated']) {
            dd('Failes to set Layer 1', $results);
        }

        return $results;
    }

    public static function bulkUpdateItemsHorizon2020($filters = [])
    {
        $esItemsBulkIndex = Config::get('nextico.structure::current_items_bulk_index_name');
        $esItemsBulkType = Config::get('nextico.structure::current_items_type_name');
        $esItemsBulk = EsItems::instance($esItemsBulkIndex, $esItemsBulkType);

        if (!self::$esItems) {
            self::$esItems = EsItems::instance($esItemsBulkIndex, $esItemsBulkType);
        }

        ////////////////////////////////////////////
        // remove horizon_2020 from current horizon_2020 items
        ////////////////////////////////////////////
        $updateRequest = [
            'index' => $esItemsBulkIndex,
            'type' => $esItemsBulkType,
            'body' => [
                'query' => [
                    'bool' => [
                        'must' => [
                            [
                                'terms' => [
                                    'horizon_2020' => [1],
                                ],
                            ],
                        ],
                    ],
                ],
                'script' => 'ctx._source.horizon_2020 = 0',
            ],
            'conflicts' => 'proceed',
            'refresh' => true, // force the engine to wait for ES to aknowledge the update
        ];

        if (!empty($filters)) {
            $updateRequest['body']['query']['bool']['filter'] = $filters;
        }

        $results = self::$esItems->esClient->updateByQuery($updateRequest);

        if ($results['total'] != $results['updated']) {
            dd('Couldn\'t reset existing Horizon 2020 items', $results);
        }

        /////////////////////////////////////
        // set horizon_2020 for the matching items 
        /////////////////////////////////////

        $horizon2020Query = Config::get('nextico.structure::horizon_2020_query', '');
        $horizon2020Query1 = Config::get('nextico.structure::horizon_2020_query_1', '');

        $updateRequest = [
            'index' => $esItemsBulkIndex,
            'type' => $esItemsBulkType,
            'body' => [
                'query' => [
                    'bool' => [
                        'filter' => [
                            [
                                'term' => [
                                    'layer_1' => 1,
                                ]
                            ],
                            [
                                [
                                    'term' => [
                                        'type' => 9,
                                    ],
                                ]
                            ],
                        ],
                        'should' => [
                            [
                                'query_string' => [
                                    'default_operator' => 'AND',
                                    'query' => $horizon2020Query,
                                    'fields' => [
                                        "title",
                                        "abstract",
                                        "extracted_abstract"
                                    ],
                                ],
                            ],
                            [
                                'query_string' => [
                                    'default_operator' => 'AND',
                                    'query' => $horizon2020Query1,
                                    'fields' => [
                                        "publisher.organisation_name"
                                    ],
                                ],
                            ],
                            [
                                'term' => [
                                    'crawler_id' => 10
                                ],
                            ],
                        ],
                        'minimum_should_match' => 1,
                    ],
                ],
                'script' => 'ctx._source.horizon_2020 = 1',
            ],
            'conflicts' => 'proceed',
            'refresh' => true, // force the engine to wait for ES to aknowledge the update
        ];

        if (!empty($filters)) {
            $updateRequest['body']['query']['bool']['filter'] = $filters;
        }

        //die(json_encode($updateRequest, JSON_PRETTY_PRINT));

        $results = self::$esItems->esClient->updateByQuery($updateRequest);

        if ($results['total'] != $results['updated']) {
            dd('Failed to set Horizon 2020 items', $results);
        }

        return $results;
    }

    public static function bulkSyncItemsLayerOneToDb(&$bar = null, $filters = [])
    {
        // reset all items layer 1 to 0
        DB::table('nextico_structure_items')->update(['layer_1' => 0]);

        //  select all layer 1 items from ES and update the corresponding items in MySQL DB 
        $chunkSize = 1000;
        $searchClass = new SearchClass;
        $infoItems = $searchClass->getAdvancedSearchResults([
            'filters' => $filters,
        ], 1, 1);
        $totalItems = $infoItems['hits']['total'];

        if ($totalItems > 0) {

            $bar && $bar->start($totalItems);

            $batches = intval(ceil($totalItems / $chunkSize));

            for ($i = 1; $i <= $batches; $i++) {
                // get layer 1 items 
                $items = $searchClass->getAdvancedSearchResults([
                    'filters' => $filters,
                ], $i, $chunkSize);

                // get the IDs of found items 
                $ids = collect($items['hits']['hits'])->pluck('_id')->toArray();

                // update layer_1 field in DB 
                DB::table('nextico_structure_items')->whereIn('id', $ids)->update(['layer_1' => 1]);

                $bar && $bar->advance(count($ids));
            }

            $bar && $bar->finish();
        }

        return $totalItems;
    }

    /**
     * Import items from ElasticSearch to MySQL DB
     * @param mixed $bar
     * @param mixed $filters
     * @return mixed
     */
    public static function bulkSyncItemsFromElasticSearchToDb(&$bar = null, $filters = [], $skip = 0)
    {
        // truncate the table
        if ($skip == 0) {
            // truncate the table if we do a full sync
            DB::table('nextico_structure_items_es')->truncate();
        }

        //  select all layer 1 items from ES and update the corresponding items in MySQL DB 
        $chunkSize = 1000;
        
        $searchClass = new SearchClass(['indexName' => 'items_bulk']); // use the items_bulk index

        $infoItems = $searchClass->getAdvancedSearchResults([], 1, 1);
        $totalItems = $infoItems['hits']['total'];

        $tableFields = [
            'id',
            'parent_id',
            'type',
            'book_type',
            'title',
            'original_title',
            'subtitle',
            'original_subtitle',
            'abstract',
            'original_abstract',
            'journal_id',
            'issue',
            'volume',
            'page_numbers',
            'publisher_id',
            'year',
            'end_year',
            'authors_affilitations',
            'doi',
            'issn',
            'eissn',
            'isbn',
            'eisbn',
            'lccn',
            'oclc',
            'url',
            'access_type',
            'language',
            'online_publication_date',
            'table_of_contents',
            'edition',
            'total_number_of_pages',
            'location',
            'parent_entity',
            'project_acronym',
            'project_id',
            'funding_organisation_id',
            'dataset_id',
            'organisation_id',
            'frequency',
            'status',
            'created_at',
            'updated_at',
            'scopus_type',
            'scopus_subtype',
            'unpaywall_genre',
            'scopus_id',
            'imported_data',
            'source_item_id',
            'scopus_pii',
            'crawler_id',
            'source_type',
            'created_ip',
            'updated_ip',
            'html_crawler_id',
            'item_number',
            'meta_data',
            'manual_submission',
            'citations_count',
            'wos_id',
            'deleted_at',
            'wos_citations_count',
            'wos_citations_last_updated',
            'layer_1',
            'recovered_item',
        ];

        if ($totalItems > 0) {

            $startPage = 1;
            if($skip > 0) {
                $totalItems -= $skip;
                $startPage = floor($skip / $chunkSize);
            }

            $batches = intval(ceil($totalItems / $chunkSize));

            $bar && $bar->start($totalItems);

            for ($i = $startPage; $i <= $batches; $i++) {

                dump('Page: ' . $i . ' of ' . $batches . ' / Chunk size: '. $chunkSize . ' / Total: ' . $totalItems);


                // get layer 1 items 
                $items = $searchClass->getAdvancedSearchResults([
                    'filters' => $filters,
                ], $i, $chunkSize, null, 'id', 'asc', false);

                try {
                    if(is_array($items['hits']['hits'])) {
                        foreach ($items['hits']['hits'] as $esItem) {
                            $item = [];
                            foreach ($tableFields as $field) {
                                
                                if(isset($esItem['_source'][$field]) && is_array($esItem['_source'][$field])) {
                                    if($field == 'meta_data') {
                                        $esItem['_source'][$field] = json_encode($esItem['_source'][$field]);
                                    } else {
                                        dd($field, $esItem['_source'][$field], $esItem['_source']);
                                    }
                                    
                                }
                                $item[$field] = $esItem['_source'][$field] ?? null;
                            }
        
                            $extraFields = array_diff_key($esItem['_source'], array_flip($tableFields));
                            if(!empty($extraFields)) {
                                $item['raw_json'] = json_encode(($extraFields));
                            }
        
                            DB::table('nextico_structure_items_es')->insert($item);
                        }
    
                        $bar && $bar->advance($chunkSize);
                    } else {
                        dd($items);
                    }
                    

                } catch (\Throwable $th) {
                    traceLog($th);
                    dump($th->getMessage());
                }

            }

            $bar && $bar->finish();
        }

        return $totalItems;
    }

    public static function updateCurrentIndexAlias($newIndexName, $aliasName = 'items_bulk', $filters = [])
    {
        $esClient = EsItems::getClient();

        // check if the current aliasName exists 
        $aliasExists = $esClient->indices()->existsAlias([
            'name' => $aliasName
        ]);

        if ($aliasExists) {
            // get the current indexes associated with this aliasName 
            $indexAliases = $esClient->indices()->getAlias([
                'name' => $aliasName
            ]);

            // iterate and remove each index association to the aliasName 
            foreach ($indexAliases as $indexName => $aliases) {
                $esClient->indices()->deleteAlias([
                    'index' => $indexName,
                    'name' => $aliasName
                ]);
            }
        }

        // add the new association between newIndexName and aliasName
        $addAction = [
            'index' => $newIndexName,
            'alias' => $aliasName
        ];

        // add the filters, if any was specified 
        if (!empty($filters)) {
            $addAction['filter'] = $filters;
        }

        // setup the request params 
        $params['body'] = array(
            'actions' => [
                [
                    'add' => $addAction
                ]
            ]
        );

        $response = $esClient->indices()->updateAliases($params);

        return $response;
    }
}
