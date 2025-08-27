<?php

namespace Nextico\Structure\Classes;

use DB;
use Flash;
use stdClass;
use Nextico\Structure\Classes\Utils;
use Illuminate\Support\Facades\Cache;
use October\Rain\Database\Collection;
use October\Rain\Support\Facades\Config;
use Nextico\Elasticsearch\Classes\EsItems;
use Nextico\Crawler\Models\Crawler as CrawlerModel;
use Nextico\Structure\Models\Entity as EntityModel;
use Nextico\Structure\Models\ItemBase as ItemBaseModel;
use Nextico\Structure\Models\Taxonomy as TaxonomyModel;
use Nextico\Structure\Classes\Taxonomies as TaxonomiesClass;


class Search
{
    public $viewType = 'index';
    public $esClient;
    public $taxonomiesTree;
    public $indexName = 'items';
    public $typeName = 'item';

    public function __construct($config = [])
    {

        $this->indexName = isset($config['indexName']) ? $config['indexName'] : $this->indexName;
        $this->typeName = isset($config['typeName']) ? $config['typeName'] : $this->typeName;

        $this->esClient = EsItems::instance($this->indexName, $this->typeName);
    }

    public function searchByIds($ids = [], $page = 1, $size = 100, $sortingType = 'relevance', $sortingDirection = 'desc')
    {
        $items = [];

        if (!empty($ids)) {
            $items = $this->getAdvancedSearchResults([
                'query' => 'id:(' . implode(' OR ', $ids) . ')',
            ], $page, $size, ['id'], $sortingType, $sortingDirection);
        }
        return $items;
    }

    public function getChordsResults($inputParams = [])
    {
        $selectedTaxonomies = array_get($inputParams, 'selectedTaxonomies', []);
        $aggsFilters = [];

        foreach ($selectedTaxonomies as $tId => $tTitle) {
            $aggsFilters[$tId] = [
                'terms' => [
                    'taxonomy_ids' => [$tId],
                ],
            ];
        }

        $searchParams = [
            'index' => $this->indexName,
            'type' => $this->typeName,
            'body' => [
                'size' => 0,
                'query' => [
                    'bool' => [
                        'must_not' => [
                            [
                                'exists' => [
                                    'field' => 'deleted_at',
                                ],
                            ],
                        ],
                        'must' => [
                            [
                                'term' => [
                                    'layer_1' => 1,
                                ],
                            ],
                        ],
                    ],
                ],
                'aggs' => [
                    'interactions' => [
                        'adjacency_matrix' => [
                            'filters' => $aggsFilters,
                            // 'filters' => [
                            //     '4' => [
                            //         'terms' => [
                            //             'taxonomy_ids' => [4],
                            //         ],
                            //     ],
                            //     '5' => [
                            //         'terms' => [
                            //             'taxonomy_ids' => [5],
                            //         ],
                            //     ],
                            //     '6' => [
                            //         'terms' => [
                            //             'taxonomy_ids' => [6],
                            //         ],
                            //     ],
                            // ],
                        ],
                    ],
                ],
            ],
        ];

        // Utils::dd($searchParams);

        try {
            $items = $this->esClient->search($searchParams);
        } catch (\Elasticsearch\Common\Exceptions\BadRequest400Exception $ex) {
            $error = json_decode($ex->getMessage());
            $errorReason = $error->error->root_cause[0]->reason;

            Flash::error($errorReason);

            return false;
        } catch (\Exception $ex) {
            //$this->_dd($ex->getMessage());
            Flash::error($ex->getMessage());

            return false;
        }

        return $items;
    }

    public function getAdvancedSearchResults($inputParams = [], $page = 1, $size = 100, $fieldsToSearch = null, $sortingType = 'relevance', $sortingDirection = 'desc', $debug = false)
    {
        $queryFilters = [];
        $aggsFilters = [];

        if (empty($fieldsToSearch)) {
            $fieldsToSearch = [
                "title",
                "original_title",
                "abstract",
                "original_abstract",
                "extracted_abstract",
                "subtitle",
                "authors_names",
                "meta_data",
                // "table_of_contents",
                "project_id",
                "project_acronym",
                "isbn",
                "eisbn",
                "issn",
                "eissn",
                "doi",
                "keywords",
            ];
        }

        $query = isset($inputParams['query']) ? $inputParams['query'] : '';

        // remove any characters not allowed
        $query = preg_replace('#[/\!]+#', ' ', $query);

        // remove any spaces BEFORE any colon
        $query = preg_replace('#[\s]+:#', ':', $query);

        // replace Word or keyboard quote character with a single char placeholder to match different variations of this sign
        $query = str_replace(["’", "'"], "?", $query);

        $query = str_ireplace('author:', 'authors_names:', $query);

        // remove any colon : that is not "attached" to one of the search fields, otherwise it doesn't return any results
        // using negative lookbehind patterns for all search fields, like this (?<!title)(?<!authors_names):
        // which matches any colon that is not preceded by title OR authors_names
        $lookBehindPattern = '#(?<!' . implode(')(?<!', $fieldsToSearch) . '):#';
        $query = preg_replace($lookBehindPattern, ' ', $query);

        $page = $page < 1 ? 1 : $page;
        $from = ($page - 1) * $size;

        // handle the selected taxonomy, if we are on a taxonomy page
        $selectedTaxonomyId = isset($inputParams['selectedTaxonomyId']) ? intval($inputParams['selectedTaxonomyId']) : null;
        $selectedTaxonomy = null;
        $taxonomyChildren = [];
        $taxonomyChildrenSearchQueries = [];

        if ($selectedTaxonomyId)
        {
            // we need to use dynamic class alias for taxonomy since we don't know which actual taxonomy model it belongs to
            $rawSelectedTaxonomy = DB::table('nextico_structure_taxonomies')->find($selectedTaxonomyId);
            if (!empty($rawSelectedTaxonomy) && $rawSelectedTaxonomy->category == 2)
            {
                // class_alias('Nextico\Structure\Models\IntegrationTaxonomy', 'Nextico\Structure\Classes\TaxonomyModelDynamic');
                $selectedTaxonomy = \Nextico\Structure\Models\IntegrationTaxonomy::find($selectedTaxonomyId);
            }
            else
            {
                // class_alias('Nextico\Structure\Models\Taxonomy', 'Nextico\Structure\Classes\TaxonomyModelDynamic');
                $selectedTaxonomy = \Nextico\Structure\Models\Taxonomy::find($selectedTaxonomyId);
            }

            $taxonomyChildren = TaxonomiesClass::getTaxonomyChildren($selectedTaxonomyId);

            // if this is not a final branch (if it has children)
            // we show the aggregated data of all children
            if (!empty($taxonomyChildren))
            {
                $taxonomyChildrenSearchQueries = TaxonomiesClass::getTaxonomiesConfigs($taxonomyChildren);
            }
        }

        // find if we have taxonomy filters and get the query configs for them, in order to use in results sorting
        $filterTaxonomiesSearchQueries = [];

        if (isset($inputParams['taxonomies']))
        {
            $filterTaxonomies = DB::table('nextico_structure_taxonomies')->whereIn('id', $inputParams['taxonomies'])->get();
            foreach ($filterTaxonomies as $filterTaxonomy)
            {
                $filterTaxonomyId = $filterTaxonomy->id;
                if ($filterTaxonomy->category == 2)
                {
                    $selectedTaxonomy = \Nextico\Structure\Models\IntegrationTaxonomy::find($filterTaxonomyId);
                }
                else
                {
                    $selectedTaxonomy = \Nextico\Structure\Models\Taxonomy::find($filterTaxonomyId);
                }

                $taxonomySearchParams = TaxonomiesClass::getTaxonomyConfig($selectedTaxonomy);
                $taxonomySearchParamsPrepared = TaxonomiesClass::prepareSearchParamsAdvanced($taxonomySearchParams);

                $taxonomyAdvancedQuery = trim($taxonomySearchParamsPrepared['body']['query']['bool']['must']['query_string']['query']);

                if (!empty($taxonomyAdvancedQuery))
                {
                    $filterTaxonomiesSearchQueries[$filterTaxonomyId] = $taxonomyAdvancedQuery;
                }
            }
        }

        switch ($sortingType) {

            case 'citations':
                $sortingConfig = [
                    "wos_citations_count" => [
                        "order" => $sortingDirection,
                    ],
                    "_score" => [
                        "order" => "desc",
                    ],
                ];
                break;

            case 'title':
                $sortingConfig = [
                    "title.keyword" => [
                        "order" => $sortingDirection,
                    ],
                    "_score" => [
                        "order" => "desc",
                    ],
                ];
                break;

            case 'date':
                $sortingConfig = [
                    'year' => [
                        'order' => $sortingDirection,
                    ],
                    'online_publication_date' => [
                        'order' => $sortingDirection
                    ],
                    "_score" => [
                        "order" => "desc",
                    ],
                ];
                break;

            case 'id':
                $sortingConfig = [
                    'id' => [
                        'order' => $sortingDirection,
                    ],
                ];
                break;

            default:
                $sortingConfig = [
                    "_score" => [
                        "order" => "desc",
                    ],
                    'year' => [
                        'order' => 'desc',
                    ],
                    'online_publication_date' => [
                        'order' => 'desc'
                    ],
                ];
                break;
        }

        $searchParams = [
            'index' => $this->indexName,
            'type' => $this->typeName,
            'body' => [
                'from' => $from,
                'size' => $size,
                'track_scores' => true,
                'sort' => $sortingConfig,
                'query' => [],

            ]
        ];

        // skip items that have been soft deleted (have the field deleted_at present)
        $searchParams['body']['query']['bool']['must_not'][] = [
            'exists' => [
                'field' => 'deleted_at'
            ],
        ];

        $searchParams['body']['query']['bool']['must']['query_string'] = [
            'default_operator' => 'AND',
            'fields' => $fieldsToSearch,
        ];

        // by default, when there's no real search query we want to use the query for scoring, not for filtering, so we make it optional
        $minimumShouldMatch = 0;

        $filtersQueryArray = [];

        if (!empty($query)) {

            $filtersQueryArray[] = $query;
            $minimumShouldMatch = 1;

            if (!array_get($inputParams, 'no_highlight')) {
                // highlight the search terms
                $searchParams['body']['highlight'] = [
                    'fields' => [
                        'title' => new \stdClass(),
                        'abstract' => new \stdClass(),
                        'extracted_abstract' => new \stdClass(),
                        "subtitles" => new \stdClass(),
                        "authors_names" => new \stdClass(),
                        "meta_data" => new \stdClass(),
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
                    'number_of_fragments' => 0, // return the whole field content

                    // we only want to highlight terms from the explicit search string, not the ones from Layer1 or Taxonomy
                    'highlight_query' => [
                        'bool' => [
                            'must' => [
                                'query_string' => [
                                    'default_operator' => 'AND',
                                    'query' => $query,
                                    'fields' => $fieldsToSearch,
                                ],
                            ],
                        ],
                    ],
                ];
            }
        }

        // if this is a taxonomy page, use it's query config for query and relevance calculation
        if ($selectedTaxonomy) {
            $selectedTaxonomySearchParams = TaxonomiesClass::getTaxonomyConfig($selectedTaxonomy);
            $taxonomySearchParamsPrepared = TaxonomiesClass::prepareSearchParamsAdvanced($selectedTaxonomySearchParams);

            if (isset($taxonomySearchParamsPrepared['body']['query']['bool']['must']['query_string']['query'])) {
                $taxonomyAdvancedQuery = trim($taxonomySearchParamsPrepared['body']['query']['bool']['must']['query_string']['query']);



                if (empty($filtersQueryArray) && !empty($taxonomyAdvancedQuery)) {
                    $filtersQueryArray[] = $taxonomyAdvancedQuery;
                }
            }

            // if this is a list of children items and we don't have any taxonomy filter applied (to get the sorting from it)
            // we use all the children queries to get the data relevance
            elseif (empty($filtersQueryArray) && !empty($taxonomyChildrenSearchQueries) && empty($filterTaxonomiesSearchQueries)) {
                // this generates a very heavy advanced query, which we don't need, since we already have the data filterd
                // $filtersQueryString = '(' . implode(') OR (', $taxonomyChildrenSearchQueries) . ')';
                // $searchParams['body']['query']['bool']['must']['query_string']['query'] = $filtersQueryString;

                // we only need these for scoring data, so we try to extract the keywords from all the children queries use them as query for getting the score
                // convert all advanced queries to a single string
                $taxonomyChildrenSearchQueriesString = implode(' ', $taxonomyChildrenSearchQueries);

                // remove parenthesis and AND and OR operators
                $taxonomyChildrenSearchQueriesString = mb_strtolower(str_replace(['(', ')', '\'', ' AND ', ' OR '], ['', '', '', ' ', ' '], $taxonomyChildrenSearchQueriesString));

                $taxonomyChildrenSearchQueriesString = str_replace(['“', '”', '"'], '', $taxonomyChildrenSearchQueriesString);

                /*
                // replace Word double quotes
                $taxonomyChildrenSearchQueriesString = str_replace(['“', '”'], '"', $taxonomyChildrenSearchQueriesString);

                // find all quotes strings and extract them as expressions
                preg_match_all('#\"[^\"]+\"#', $taxonomyChildrenSearchQueriesString, $matches);

                // remove found quotes strings from the main string
                $taxonomyChildrenSearchQueriesString = str_replace($matches[0], ' ', $taxonomyChildrenSearchQueriesString);

                // remove the wildcard and the double quotes inside quoted expressions, since it doesn't work there
                foreach($matches[0] as $k => $v) {
                    $matches[0][$k] = str_replace(['"'], '', $v);
                }
                /**/

                $taxonomyChildrenSearchQueriesString = preg_replace('#\^[\d]+#', '', $taxonomyChildrenSearchQueriesString);

                // explode the main string into an array of single words, to unify them and get their boost factor
                // the more times a word apears in the array, the bigger the boost
                $singleWordsArray = preg_split('#[\s]+#', $taxonomyChildrenSearchQueriesString);

                $uniqueWordsArray = [];

                foreach ($singleWordsArray as $singleWord) {
                    if (!isset($uniqueWordsArray[$singleWord])) {
                        $uniqueWordsArray[$singleWord] = 1; // this word is present 1 time
                    } else {
                        $uniqueWordsArray[$singleWord]++; //increase the count each time the word is found
                    }
                }

                // put back the keywords, with the boost factor added
                $keywordsArray = [];
                foreach ($uniqueWordsArray as $uniqueWord => $boostFactor) {
                    if ($boostFactor > 1) {
                        $keywordsArray[] = $uniqueWord . '^' . $boostFactor;
                    } else {
                        // comment out for now, to keep only the keywords with boost factor higher than 1
                        // in hopes to increase the speed of search
                        //$keywordsArray[] = $uniqueWord;
                    }
                }

                // $taxonomyChildrenQueriesArray = array_merge($keywordsArray, $matches[0]);
                $taxonomyChildrenQueriesArray = $keywordsArray;

                // put back together the new, optimised query string
                // this should give us relevance scoring
                // without the overhead of using hundreds of advanced search queries in a single query
                $taxonomyChildrenSearchQueriesStringOptimised = implode(' OR ', $taxonomyChildrenQueriesArray);

                $searchParams['body']['query']['bool']['must']['query_string']['query'] = $taxonomyChildrenSearchQueriesStringOptimised;
            }
        }


        // if we don't have any query, we use either taxonomy queries or layer 1 queries for getting score
        if (empty($filtersQueryArray)) {

            // if we have taxonomies submitted as filters, use their advanced queries for getting relevance information
            if (!empty($filterTaxonomiesSearchQueries)) {
                $filtersQueryArray[] = '(' . implode(') AND (', $filterTaxonomiesSearchQueries) . ')';
            }

            // else, when there's not other scoring option, include the layer 1 terms in the query for relevance scoring
            elseif ($this->indexName !== 'items_bulk' && (!isset($searchParams['body']['query']['bool']['must']['query_string']['query']) || empty($searchParams['body']['query']['bool']['must']['query_string']['query']))) {
                $filtersQueryArray[] = Utils::generateLayer1FiltersAdvanced();
                $searchParams['body']['query']['bool']['must']['query_string']['fields'] = [
                    "title",
                    "abstract",
                    "extracted_abstract",
                    "subtitle",
                    "table_of_contents",
                ];
            }
        }

        // after all the possible variations, if we have some query, put it back in the search params
        if (!empty($filtersQueryArray)) {
            $filtersQueryString = '(' . implode(') AND (', $filtersQueryArray) . ')';
            $searchParams['body']['query']['bool']['must']['query_string']['query'] = $filtersQueryString;
        }


        // replace the minimum_should_match multi-value array resulted from taxonomy merges with the correct value
        if (isset($searchParams['body']['query']['bool']['should']) && !empty($searchParams['body']['query']['bool']['should'])) {
            $searchParams['body']['query']['bool']['minimum_should_match'] = 1;
        }

        $itemsFilters = [
            'types' => [
                'key' => 'types',
                'field' => 'type',
                'size' => 20,
            ],
            'years' => [
                'key' => 'years',
                'field' => 'year',
                'size' => 200,
            ],
            'languages' => [
                'key' => 'languages',
                'field' => 'language',
                'size' => 150,
            ],
            'publishers' => [
                'key' => 'publishers',
                'field' => 'publisher_id',
                'size' => 100,
            ],
            'publications' => [
                'key' => 'publications',
                'field' => 'parent_id',
                'size' => 200,
            ],
            'selectedTaxonomyId' => [
                'key' => 'selectedTaxonomyId',
                'field' => 'taxonomy_ids',
                'size' => 300,
            ],
            'taxonomies' => [
                'key' => 'taxonomies',
                'field' => 'taxonomy_ids',
                'size' => 300,
            ],
        ];

        foreach ($itemsFilters as $k => $v) {

            if (isset($inputParams[$k]) && !empty($inputParams[$k])) {
                // for taxonomies, the logic is not additive; we need to find the intersection if taxonomy_ids
                if ($v['key'] == 'taxonomies') {
                    foreach ($inputParams[$k] as $taxonomyId) {
                        $queryFilters[$v['key']][] = [
                            'term' => [
                                $v['field'] => $taxonomyId,
                            ],
                        ];
                    }
                } else {
                    if ($v['key'] == 'selectedTaxonomyId' && !empty($taxonomyChildren)) {
                        $queryFilters[$v['key']] = [
                            'terms' => [
                                $v['field'] => $taxonomyChildren,
                            ],
                        ];
                    } else {
                        $queryFilters[$v['key']] = [
                            'terms' => [
                                $v['field'] => !is_array($inputParams[$k]) ? [$inputParams[$k]] : $inputParams[$k],
                            ],
                        ];
                    }
                }
            }

            $aggsFilters[$v['key']] = [
                'terms' => [
                    'field' => $v['field'],
                    'size'  => $v['size'],
                ]
            ];
        }

        $aggsQueriesParams = [];

        if (!empty($queryFilters)) {
            $searchParams['body']['query']['bool']['filter'] = array_values($queryFilters);
        }

        // if we manually send some filters to the search params, we merge those filters with the rest
        if (isset($inputParams['filters']) && !empty($inputParams['filters'])) {
            if (!isset($searchParams['body']['query']['bool']['filter'])) {
                $searchParams['body']['query']['bool']['filter'] = [];
            }
            $searchParams['body']['query']['bool']['filter'] = array_merge($searchParams['body']['query']['bool']['filter'], $inputParams['filters']);
        }

        // dd($searchParams);

        // remove the empty query, if we don't have anthing here, to prevent ES errors
        if (!isset($searchParams['body']['query']['bool']['must']['query_string']['query']) || empty($searchParams['body']['query']['bool']['must']['query_string']['query'])) {
            unset($searchParams['body']['query']['bool']['must']);
        }

        // move the must.query_string as a sub-option of a should search, and use manual_submission = 1 as alternate matching
        // since there are manually submitted items that don't actually match Layer 1 query
        if (isset($searchParams['body']['query']['bool']['must'])) {

            $searchParams['body']['query']['bool']['should'][] = $searchParams['body']['query']['bool']['must'];
            $searchParams['body']['query']['bool']['minimum_should_match'] = $minimumShouldMatch;

            $searchParams['body']['query']['bool']['must'] = [
                [
                    'match_all' => new stdClass,
                ],
            ];

            //$aggsParams['body']['query']['bool']['must'] = $searchParams['body']['query']['bool']['must'];
        }

        foreach ($itemsFilters as $k => $v) {

            // create a clone of the current set of filters
            $applyFilters = $queryFilters;

            // remove the current filter from the aggregation, in order to get the counter for the other options from it;
            // don't do it for taxonomies, where we need to intersect with the selected taxonomies
            if (isset($applyFilters[$k]) && $v['key'] != 'taxonomies') {
                unset($applyFilters[$k]);
            }

            $aggsParams = [
                'index' => $this->indexName,
                'type' => $this->typeName,
                'body' => [
                    'size' => 0,
                    'aggs' => [],
                ],
            ];

            if (count($applyFilters)) {
                $aggsParams['body']['query']['bool']['filter'] = array_values($applyFilters);
            }

            $aggsParams['body']['aggs'] = [
                $k => $aggsFilters[$k]
            ];

            // skip items that have been soft deleted (have the field deleted_at present)
            $aggsParams['body']['query']['bool']['must_not'] = $searchParams['body']['query']['bool']['must_not'];

            // if we have a query that filters the results in the should section, we need to apply it to the filter queries as well,
            // to get the correct number of items in aggregated results
            if ($minimumShouldMatch > 0 && isset($searchParams['body']['query']['bool']['should']) && !empty($searchParams['body']['query']['bool']['should'])) {
                $aggsParams['body']['query']['bool']['should'] = $searchParams['body']['query']['bool']['should'];
                $aggsParams['body']['query']['bool']['minimum_should_match'] = $searchParams['body']['query']['bool']['minimum_should_match'];
            }

            $aggsQueriesParams[$k] = $aggsParams;
        }



        if (isset($searchParams['body']['query']['bool']) && empty($searchParams['body']['query']['bool'])) {
            unset($searchParams['body']['query']);
        }

        if(array_get($inputParams, 'debug')) {
            Utils::dd($searchParams['body']);
            // Utils::dd($aggsQueriesParams);
        }
        
        $items = [
            'hits' => [
                'total' => 0,
                'hits' => [],
            ],
            'aggregations' => [],
        ];

        if($debug) {
            dd(json_encode($searchParams)); 
        }

        try {
            $items = $this->esClient->search($searchParams);
            $items = $this->processItems($items);

            foreach ($aggsQueriesParams as $k => $v) {
                $aggData = $this->esClient->search($v);
                $items['aggregations'][$k] = $this->processAggregationData($aggData['aggregations'][$k]['buckets']);
            }
        } catch (\Elasticsearch\Common\Exceptions\BadRequest400Exception $ex) {
            $error = json_decode($ex->getMessage());
            $errorReason = $error->error->root_cause[0]->reason;
            //$this->_dd($errorReason);
            Flash::error($errorReason);

            return false;
        } catch (\Exception $ex) {
            //$this->_dd($ex->getMessage());
            Flash::error($ex->getMessage());

            return false;
        }

        return $items;
    }

    public function getSearchResults($inputParams = [], $page = 1, $size = 100, $fieldsToSearch = null)
    {
        //Utils::pp($inputParams);

        $query = isset($inputParams['query']) ? $inputParams['query'] : '';

        if (empty($fieldsToSearch)) {
            $fieldsToSearch = [
                "title^5",
                "abstract^5",
                "extracted_abstract^5",
                "subtitle^5",
                "authors_names^20",
                "publisher.organisation_name",
                "table_of_contents",
                "url",
                "project_id",
                "project_acronym",
                "isbn",
                "eisbn",
                "issn",
                "eissn",
                "doi",
            ];
        }

        $page = $page < 1 ? 1 : $page;
        $from = ($page - 1) * $size;

        $searchParams = [
            'index' => $this->indexName,
            'type' => $this->typeName,
            'body' => [
                'from' => $from,
                'size' => $size,
                'sort' => [
                    "_score" => [
                        "order" => "desc",
                    ],
                    'year' => [
                        'order' => 'desc',
                    ],
                    'online_publication_date' => [
                        'order' => 'desc'
                    ],
                ],
                'query' => [],
            ]
        ];


        // handle the exact phrase extraction and query
        // find quted expressions, for which we perform expression match

        $matchPhraseKeywords = [];
        preg_match_all('#[\"]{1}([^\"]+)[\"]{1}#mi', $query, $matches);
        if (!empty($matches[1])) {
            $matchPhraseKeywords = $matches[1];

            $query = trim(str_replace($matches[0], ' ', $query));
            $query = preg_replace('#\s+#', ' ', $query);
        }

        $regexQuery = '';
        if (!empty($matchPhraseKeywords)) {
            $regexQuery = '"' . implode('" OR "', $matchPhraseKeywords) . '"';
        }

        if (!empty($regexQuery)) {
            $searchParams['body']['query']['bool']['must']['query_string'] = [
                'fields' => $fieldsToSearch,
                "query" => $regexQuery,
            ];
        }


        // handle the selected taxonomy, if we are on a taxonomy page
        $selectedTaxonomyId = isset($inputParams['selectedTaxonomyId']) ? intval($inputParams['selectedTaxonomyId']) : null;
        $selectedTaxonomy = null;

        if ($selectedTaxonomyId) {
            $selectedTaxonomy = TaxonomyModel::find($selectedTaxonomyId);
        }

        // find if we have taxonomy filters and get the query configs for them, in order to use in results sorting
        $taxonomyQueryConfigs = [];

        if (isset($inputParams['taxonomies'])) {
            $filterTaxonomies = TaxonomyModel::whereIn('id', $inputParams['taxonomies'])->get();
            $filterTaxonomiesSearchParams = [];

            foreach ($filterTaxonomies as $filterTaxonomy) {
                $filterTaxonomyId = $filterTaxonomy->id;

                $taxonomySearchParams = TaxonomiesClass::getTaxonomyConfig($filterTaxonomy);
                $filterTaxonomiesSearchParams[$filterTaxonomyId] = TaxonomiesClass::prepareSearchParams($taxonomySearchParams['query'], $taxonomySearchParams['keywordsSelected']);

                $taxonomyQueryConfigs = array_merge_recursive($taxonomyQueryConfigs, $filterTaxonomiesSearchParams[$filterTaxonomyId]['body']['query']);
            }
        }

        $queryFilters = [];
        $aggsFilters = [];

        $queryData = [$query];
        $queryString = implode(' ', $queryData);

        // handle the query string query
        if (!empty($queryString)) {
            $searchParams['body']['query']['bool']['must'] = [
                [
                    "multi_match" => [
                        "query" => $queryString,
                        "fields" => $fieldsToSearch,
                        "type" => 'most_fields'
                    ],
                ]
            ];
        }

        // if this is a taxonomy page, use it's query config for query and relevance calculation
        if ($selectedTaxonomy) {
            $selectedTaxonomySearchParams = TaxonomiesClass::getTaxonomyConfig($selectedTaxonomy);
            $selectedTaxonomyQueryConfig = TaxonomiesClass::prepareSearchParams($selectedTaxonomySearchParams['query'], $selectedTaxonomySearchParams['keywordsSelected']);

            $searchParams['body']['query'] = array_merge_recursive($searchParams['body']['query'], $selectedTaxonomyQueryConfig['body']['query']);
        }
        // if we have taxonomies submitted as filters
        elseif (!empty($taxonomyQueryConfigs)) {
            $searchParams['body']['query'] = array_merge_recursive($searchParams['body']['query'], $taxonomyQueryConfigs);
        }
        // else include the layer 1 terms in the query for relevance scoring
        elseif ($this->indexName !== 'items_bulk') {
            $searchParams['body']['query']['bool']['should'] = Utils::generateLayer1Filters();
        }

        // replace the minimum_should_match multi-value array resulted from taxonomy merges with the correct value
        if (isset($searchParams['body']['query']['bool']['should']) && !empty($searchParams['body']['query']['bool']['should'])) {
            $searchParams['body']['query']['bool']['minimum_should_match'] = 1;
        }

        $itemsFilters = [
            'types' => [
                'key' => 'types',
                'field' => 'type',
                'size' => 20,
            ],
            'years' => [
                'key' => 'years',
                'field' => 'year',
                'size' => 200,
            ],
            'publishers' => [
                'key' => 'publishers',
                'field' => 'publisher_id',
                'size' => 100,
            ],
            'publications' => [
                'key' => 'publications',
                'field' => 'parent_id',
                'size' => 200,
            ],
            'selectedTaxonomyId' => [
                'key' => 'selectedTaxonomyId',
                'field' => 'taxonomy_ids',
                'size' => 300,
            ],
            'taxonomies' => [
                'key' => 'taxonomies',
                'field' => 'taxonomy_ids',
                'size' => 300,
            ],
        ];

        foreach ($itemsFilters as $k => $v) {

            if (isset($inputParams[$k]) && !empty($inputParams[$k])) {
                $queryFilters[$v['key']] = [
                    'terms' => [
                        $v['field'] => !is_array($inputParams[$k]) ? [$inputParams[$k]] : $inputParams[$k]
                    ]
                ];
            }

            $aggsFilters[$v['key']] = [
                'terms' => [
                    'field' => $v['field'],
                    'size'  => $v['size'],
                ]
            ];
        }

        $aggsQueriesParams = [];



        if (!empty($queryFilters)) {
            $searchParams['body']['query']['bool']['filter'] = array_values($queryFilters);
        }

        //$this->_dd($searchParams);
        // $this->_dd($itemsFilters);
        // generate the queries for the current filter aggergations
        foreach ($itemsFilters as $k => $v) {

            // create a clone of the current set of filters
            $applyFilters = $queryFilters;

            // remove the current filter from the aggregation, in order to get the counter for the other options from it
            if (isset($applyFilters[$k])) {
                unset($applyFilters[$k]);
            }

            $aggsParams = [
                'index' => $this->indexName,
                'type' => $this->typeName,
                'body' => [
                    'size' => 0,
                    'aggs' => [],
                ],
            ];

            if (isset($searchParams['body']['query']['bool']['must'])) {
                $aggsParams['body']['query']['bool']['must'] = $searchParams['body']['query']['bool']['must'];
            }

            if (count($applyFilters)) {
                $aggsParams['body']['query']['bool']['filter'] = array_values($applyFilters);
            }

            $aggsParams['body']['aggs'] = [
                $k => $aggsFilters[$k]
            ];
            $aggsQueriesParams[$k] = $aggsParams;
        }

        // remove the empty query, if we don't have anthing here, to prevent ES errors
        if (empty($searchParams['body']['query'])) {
            unset($searchParams['body']['query']);
        }

        // Utils::dd($searchParams);
        //$this->_dd($searchParams);
        $items = $this->esClient->search($searchParams);

        $items = $this->processItems($items);

        foreach ($aggsQueriesParams as $k => $v) {
            $aggData = $this->esClient->search($v);
            $items['aggregations'][$k] = $this->processAggregationData($aggData['aggregations'][$k]['buckets']);
        }

        return $items;
    }

    public function _pp($data)
    {
        print(json_encode($data, JSON_PRETTY_PRINT));
    }

    public function _dd()
    {
        $args = func_get_args();
        foreach ($args as $data) {
            print json_encode($data, JSON_PRETTY_PRINT);
        }
        exit();
    }

    public function processAggregationData($aggData = [])
    {
        $data = [];
        foreach ($aggData as $k => $v) {

            $data[$v['key']] = $v['doc_count'];
        }

        return $data;
    }

    public function getPageSize()
    {
        $size = $this->property('perPage');
        return $size;
    }

    /**
     * Get the list of years we have items for
     *
     * @param bool $includeCount weather to return only the array of year or include doc count for each year
     */
    public function getItemsContentTypes($includeCount = false)
    {
        $frontContentTypes = ItemBaseModel::getTypesFrontend()->toArray();
        $frontContentTypeIds = array_keys($frontContentTypes);

        $cacheKey = 'searchContentTypes' . intval($includeCount);

        $contentTypes = Cache::remember($cacheKey, 0, function () use ($includeCount, $frontContentTypes, $frontContentTypeIds) {
            $searchParams = [
                'index' => $this->indexName,
                'type' => $this->typeName,
                'body' => [
                    'size' => '0', // don't return any items, just the aggregated counters
                    'query' => [
                        'match_all' => new stdClass,
                    ],

                    'aggs' => [
                        'uniq_content_types' => [
                            'terms' => [
                                'field' => 'type',
                                'size' => 50,
                                'order' => [
                                    '_key' => 'asc',
                                ]
                            ]
                        ]
                    ]
                ]
            ];

            //Utils::dd($searchParams['body']);

            $data = $this->esClient->search($searchParams);
            $contentTypes = new Collection($data['aggregations']['uniq_content_types']['buckets']);

            $contentTypesFiltered = $contentTypes->filter(function ($item) use ($frontContentTypeIds) {
                return in_array($item['key'], $frontContentTypeIds);
            });

            $contentTypesFiltered = $contentTypesFiltered->map(function ($item, $key) use ($frontContentTypes) {
                $item['name'] = $frontContentTypes[$item['key']]['name'];
                return $item;
            });

            if (!$includeCount) {
                $contentTypesFiltered = $contentTypesFiltered->pluck('name', 'key')->toArray();
            }

            return $contentTypesFiltered;
        });

        return $contentTypes;
    }

    /**
     * Get the list of years we have items for
     *
     * @param bool $includeCount weather to return only the array of year or include doc count for each year
     */
    public function getItemsYears($includeCount = false)
    {

        $cacheKey = 'searchYears' . intval($includeCount);

        $years = Cache::remember($cacheKey, 60, function () use ($includeCount) {
            $searchParams = [
                'index' => $this->indexName,
                'type' => $this->typeName,
                'body' => [
                    'size' => '0', // don't return any items, just the aggregated counters
                    'query' => [
                        'range' => [
                            'year' => [
                                'lte' => date('Y')
                            ]
                        ],
                    ],
                    'aggs' => [
                        'uniq_year' => [
                            'terms' => [
                                'field' => 'year',
                                'size' => 200,
                                'order' => [
                                    '_key' => 'desc',
                                ]
                            ]
                        ]
                    ]
                ]
            ];

            $data = $this->esClient->search($searchParams);
            $years = $data['aggregations']['uniq_year']['buckets'];

            if (!$includeCount) {
                $years = (new Collection($years))->pluck('key')->toArray();
            }
            return $years;
        });

        return $years;
    }

    /**
     * Get the list of years we have items for
     *
     * @param bool $includeCount weather to return only the array of year or include doc count for each year
     */
    public function getItemsLanguages($includeCount = false)
    {

        $cacheKey = 'searchLanugages' . intval($includeCount);

        $results = Cache::remember($cacheKey, 60, function () use ($includeCount) {



            $searchParams = [
                'index' => $this->indexName,
                'type' => $this->typeName,
                'body' => [
                    'size' => '0', // don't return any items, just the aggregated counters
                    'aggs' => [
                        'uniq_language' => [
                            'terms' => [
                                'field' => 'language',
                                'size' => 150,
                                'order' => [
                                    '_key' => 'asc',
                                ]
                            ]
                        ]
                    ]
                ]
            ];

            $data = $this->esClient->search($searchParams);
            $results = $data['aggregations']['uniq_language']['buckets'];

            if (!$includeCount) {
                $results = (new Collection($results))->pluck('key')->toArray();
            }
            return $results;
        });

        $languagesArray = Config::get('nextico.structure::language_codes');
        $languagesArray = array_intersect_key($languagesArray, array_flip($results));

        return $languagesArray;
    }

    /**
     * Get the list of publishers
     */
    public function getItemsPublishers()
    {
        $cacheKey = 'searchPublishers';

        $items = Cache::remember($cacheKey, 0, function () {
            $searchParams = [
                'index' => $this->indexName,
                'type' => $this->typeName,
                'body' => [
                    'size' => '0', // don't return any items, just the aggregated counters
                    'aggs' => [
                        'uniq_publisher_id' => [
                            'terms' => [
                                'field' => 'publisher_id',
                                'size' => 200,
                                'order' => [
                                    '_key' => 'asc',
                                    //'_count' => 'desc',
                                ]
                            ]
                        ]
                    ]
                ]
            ];

            $data = $this->esClient->search($searchParams);
            $items = $data['aggregations']['uniq_publisher_id']['buckets'];

            $publisherIds = (new Collection($items))->pluck('key')->toArray();
            $publishers = EntityModel::select('organisation_name', 'id')->whereIn('id', $publisherIds)->orderBy('organisation_name', 'asc')->get()->pluck('organisation_name', 'id');

            foreach ($items as $k => $item) {
                if (isset($publishers[$item['key']])) {
                    $items[$k]['name'] = $publishers[$item['key']];
                } else {
                    $items[$k]['name'] = $item['key'];
                }
            }

            return $items;
        });

        return $items;
    }

    /**
     * Get the list of publications
     */
    public function getItemsPublications()
    {
        $cacheKey = 'searchPublications';

        $items = Cache::remember($cacheKey, 0, function () {
            $searchParams = [
                'index' => $this->indexName,
                'type' => $this->typeName,
                'body' => [
                    'size' => '0', // don't return any items, just the aggregated counters
                    'query' => [
                        'bool' => [
                            'filter' => [
                                'term' => [
                                    'parent.type' => 1
                                ],
                            ],
                        ],
                    ],
                    'aggs' => [
                        'uniq_publication_id' => [
                            'terms' => [
                                'field' => 'parent_id',
                                'size' => 300,
                            ],
                        ],
                    ],
                ],
            ];

            $data = $this->esClient->search($searchParams);
            $items = $data['aggregations']['uniq_publication_id']['buckets'];

            $publicationIds = (new Collection($items))->pluck('key')->toArray();

            $publications = DB::table('nextico_structure_items')
                ->where('type', 1)
                ->whereIn('id', $publicationIds)
                ->select('title', 'id')
                ->orderBy('title', 'asc')
                ->get()->pluck('title', 'id')->toArray();

            foreach ($items as $k => $item) {
                if (isset($publications[$item['key']])) {
                    $items[$k]['name'] = $publications[$item['key']];
                } else {
                    $items[$k]['name'] = $item['key'];
                }
            }

            return $items;
        });

        return $items;
    }

    public function getCurrentPage()
    {
        return intval(input('page', 1));
    }

    public static function getTypeById($typeId)
    {

        return ItemBaseModel::getTypeById($typeId);
    }

    public function processItems($items)
    {

        $maxScore = $items['hits']['max_score'];
        $items['hits']['hits'] = array_map(function ($item) use ($maxScore) {

            $item['_source']['score_percent'] = $maxScore ? round(($item['_score'] / $maxScore) * 100, 4) : 100;

            if (isset($item['highlight'])) {
                foreach ($item['highlight'] as $k => $v) {
                    $item['_source'][$k] = implode(' ', $item['highlight'][$k]);
                    // replace the double quotes from the highlight strings with single quotes, so we don't break json encodings
                    $item['_source'][$k] = str_replace('class="highlight"', 'class=\'highlight\'', $item['_source'][$k]);
                }
            }

            $item['_source']['abstract'] = isset($item['_source']['abstract']) ? strip_tags($item['_source']['abstract'], '<p><strong><b><ul><ol><li><em>') : '';
            $item['_source']['original_abstract'] = isset($item['_source']['original_abstract']) ? strip_tags($item['_source']['original_abstract'], '<p><strong><b><ul><ol><li><em>') : '';

            $item['_source']['doi'] = strip_tags($item['_source']['doi']);
            $item['_source']['authors'] = Utils::sortItemAuthors($item['_source']['authors']);
            $item['_source']['meta_data'] = json_decode(array_get($item['_source'], 'meta_data', ''), true);

            $item['_source']['title'] = strip_tags($item['_source']['title']);
            $item['_source']['item_link'] = self::getItemLink($item);
            $item['_source']['item_internal_link'] = url('item', ['slug' => str_slug(strip_tags($item['_source']['title'])), 'id' => $item['_source']['id']]);
            if (!empty($item['_source']['online_publication_date']) && empty($item['_source']['year'])) {
                $item['_source']['year'] = substr($item['_source']['online_publication_date'], 0, 4);
            }

            return $item;
        }, $items['hits']['hits']);

        return $items;
    }

    public static function getItemLink($item)
    {
        $doi = isset($item['_source']['doi']) ? $item['_source']['doi'] : (isset($item['doi']) ? $item['doi'] : '');
        if (!empty($doi)) {
            $doi = trim(str_ireplace(['http://doi.org/', 'https://doi.org/', 'http://www.doi.org/', 'https://www.doi.org/'], '', $doi), '/');
            if (!empty($doi)) {
                return 'https://doi.org/' . $doi;
            }
        }
        $url = isset($item['_source']['url']) ? $item['_source']['url'] : (isset($item['url']) ? $item['url'] : '');


        if ($url && stripos($url, 'https://') === false && stripos($url, 'http://') === false) {
            $url = 'http://' . $url;
        }
        return $url;
    }

    // ['db', 'es', 'crossref', 'scopus', 'unpaywall', 'wos']
    public function getItemDataByDoi($doiCode = '', $providers = ['db', 'es', 'crossref', 'scopus', 'unpaywall', 'wos'])
    {
        // attempt to crawl Crossref, Unpaywall and Scopus for this DOI
        // see crawler/controllers/Crawllers::onCrawlPreview() for more info

        $doiCode = preg_replace('#(https?://|)doi\.org/#i', '', $doiCode);
        $doiCode = trim($doiCode, ' .');

        $itemsToMerge = [];
        $logData = [
            'DOI Item Search for ' . $doiCode,
        ];

        $crawlConfig = [
            "params" => [
                "doi" => $doiCode,
            ],
            "parseData" => true,
            "importData" => false,
            "fullCrawl" => false,
        ];

        // Database
        if (in_array('db', $providers)) {
            $item = ItemBaseModel::where('doi', $doiCode)
                ->with('taxonomies')
                ->with('keywords')
                ->with('parent')
                ->with('publisher')
                ->with('funding_organisation')
                ->first();

            if (!empty($item)) {
                $itemArray = $item->toArray();
                $itemsToMerge[] = $itemArray;

                $logData['db_itemArray'] = $itemArray;
            }
        }

        // ElasticSearch
        if (in_array('es', $providers)) {
            $esItems = $this->getAdvancedSearchResults([
                'query' => 'doi:' . $doiCode,
            ]);
            if (isset($esItems['hits']['hits'][0]['_source'])) {
                $esItemArray = $esItems['hits']['hits'][0]['_source'];
                if (isset($esItemArray['taxonomy_ids'])) {
                    $esItemArray['taxonomies'] = TaxonomyModel::whereIn('id', $esItemArray['taxonomy_ids'])->get()->toArray();
                    unset($esItemArray['taxonomy_ids']);
                }

                $itemsToMerge[] = $esItemArray;
                $logData['esItemArray'] = $esItemArray;
            }
        }

        // Scopus
        if (in_array('scopus', $providers)) {
            $scopusCrawler = CrawlerModel::getCrawlerInstance('ScopusCrawlerByDOI', $crawlConfig);
            $scopusItem = $scopusCrawler->deepCrawl();
            $scopusItem = isset($scopusItem['items'][0]) ? $scopusItem['items'][0] : [];
            if(array_get($scopusItem, 'isbn') && is_array($scopusItem['isbn'])) {
                $scopusItem['isbn'] = array_get($scopusItem, 'isbn.0.$');
            }
            $itemsToMerge[] = $scopusItem;
            $logData['scopusItem'] = $scopusItem;
        }

        // Unpaywall
        if (in_array('unpaywall', $providers)) {
            $unpaywallCrawler = CrawlerModel::getCrawlerInstance('UnpaywallItemCrawler', $crawlConfig);
            $unpaywallItem = $unpaywallCrawler->deepCrawl();
            $unpaywallItem = isset($unpaywallItem['items'][0]) ? $unpaywallItem['items'][0] : [];
            $itemsToMerge[] = $unpaywallItem;
            $logData['unpaywallItem'] = $unpaywallItem;
        }

        // Crossref
        if (in_array('crossref', $providers)) {
            $crossrefCrawler = CrawlerModel::getCrawlerInstance('CrossrefItemCrawler', $crawlConfig);
            $crossrefItem = $crossrefCrawler->deepCrawl();
            $crossrefItem = isset($crossrefItem['items']) ? $crossrefItem['items'] : [];
            $itemsToMerge[] = $crossrefItem;
            $logData['crossrefItem'] = $crossrefItem;
        }

        // WoS (Web Of Science)
        if (in_array('wos', $providers)) {

            try {
                $wosCrawlConfig = $crawlConfig;
                $wosCrawlConfig['params'] = [
                    [
                        'query' => 'DO=' . $doiCode,
                        'start' => 1,
                        'rows' => 1,
                    ]
                ];

                $wosCrawler = CrawlerModel::getCrawlerInstance('WOSJournalArticlesByQueryCrawler', $wosCrawlConfig);
                $wosItem = $wosCrawler->deepCrawl($wosCrawlConfig);
                $wosItem = array_get($wosItem, 'items.0', []);
                $itemsToMerge[] = $wosItem;
                $logData['wosItem'] = $wosItem;

            } catch (\Throwable $th) {
                traceLog($th);
            }

        }

        $itemDataArray = Utils::mergeItemArrays($itemsToMerge);

        traceLog($logData);

        return $itemDataArray;
    }

    // ['crossref', 'wos']
    public function getItemDataByBibliography($title = '')
    {
        // attempt to crawl Crossref and WoS by title or bibliographical reference

        $title = preg_replace('#[^\w-]+#i', ' ', $title);
        $title = trim(preg_replace('#[\s]+#i', ' ', $title));

        $itemsToMerge = [];
        $logData = [
            'Bibliography Item Search for ' . $title,
        ];

        $crawlConfig = [
            "parseData" => true,
            "importData" => false,
            "fullCrawl" => false,
        ];

        // Crossref
        $crawlConfig['params'] = [
            [
                "query.bibliographic" => $title,
            ],
        ];

        $crossrefCrawler = CrawlerModel::getCrawlerInstance('CrossrefItemCrawlerByBibliographicInfo', $crawlConfig);
        $crossrefItem = $crossrefCrawler->deepCrawl();
        $crossrefItem = array_get($crossrefItem, 'items.0', []);
        $itemsToMerge[] = $crossrefItem;
        $logData['crossrefItem'] = $crossrefItem;


        $crossrefDoi = array_get($crossrefItem, 'doi');

        // if we found an item in crossref and got it's DOI, try to search WoS by that DOI to get more data
        if(!empty($crossrefDoi)) {
            // WoS (Web Of Science)
            try {
                $crawlConfig['params'] = [
                    [
                        'query' => 'DO=' . $crossrefDoi,
                        'start' => 1,
                        'rows' => 1,
                    ]
                ];

                $wosCrawler = CrawlerModel::getCrawlerInstance('WOSJournalArticlesByQueryCrawler', $crawlConfig);
                $wosItem = $wosCrawler->deepCrawl($crawlConfig);
                $wosItem = array_get($wosItem, 'items.0', []);

                // if we have authors from Crossref, remove the ones from WoS because they come in a much more incomplete format and they override the better ones from crossref
                $crossrefAuthors = array_get($crossrefItem, 'authors', []);
                if(!empty($crossrefAuthors) && array_get($wosItem, 'authors')) {
                    unset($wosItem['authors']);
                }

                $itemsToMerge[] = $wosItem;
                $logData['wosItem'] = $wosItem;

            } catch (\Throwable $th) {
                traceLog($th);
            }
        }


        $itemDataArray = Utils::mergeItemArrays($itemsToMerge);

        traceLog($logData);

        return $itemDataArray;
    }
}
