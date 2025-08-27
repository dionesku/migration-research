<?php namespace Nextico\Structure\Classes;

use Config;
use DB;
use Illuminate\Support\Facades\Request;
use Log;
use Nextico\Structure\Models\ItemBase as ItemBaseModel;
use Nextico\Structure\Models\Taxonomy as TaxonomyModel;
use Nextico\Structure\Models\IntegrationTaxonomy as IntegrationTaxonomyModel;
use Nextico\Structure\Models\TaxonomyConfig as TaxonomyConfigModel;
use Nextico\Elasticsearch\Classes\EsItems;
use October\Rain\Exception\ApplicationException;
use stdClass;

class Taxonomies 
{

    public static $esItems;
    public static $modelClass = 'Nextico\\Structure\\Models\\Taxonomy';

    /**
     * Get the children tree of the given taxonomy, down to the max level 
     */
    public static function getTaxonomyChildren($taxonomyId, $maxLevelsDown = 5, $currentLevelDown = 1, $children = []) 
    {
        $taxonomy = (self::$modelClass)::with('children')->find($taxonomyId);

        // if the selected taxonomy has children, we get their ids 
        // and then look for their children, if $maxLevelsDown permits 
        if(isset($taxonomy->children) && !empty($taxonomy->children) && $currentLevelDown <= $maxLevelsDown) {
            // merge these children in the children array 
            $taxonomChildren = $taxonomy->children->pluck('id')->toArray();
            $children = array_merge($children, $taxonomChildren);
            
            if($currentLevelDown < $maxLevelsDown) {
                $currentLevelDown++;
                foreach($taxonomChildren as $childId) {
                    $children = self::getTaxonomyChildren($childId, $maxLevelsDown, $currentLevelDown, $children);
                }
            }
        }

        return $children;
    }

    public static function getTaxonomiesConfigs($taxonomyIds) 
    {
        $taxonomiesSearchQueries = TaxonomyConfigModel::where('config_live', 1)
            ->whereIn('taxonomy_id', $taxonomyIds)
            ->get()
            ->pluck('advanced_search_query', 'taxonomy_id')
            ->toArray();

        return $taxonomiesSearchQueries;
    }

    public static function bulkUpdateItemsTaxonomies($taxonomies = [], $filters = [], $deletePreviousData = false, $skip = 0, &$bar = null) 
    {
        if(empty($taxonomies)) {
            $taxonomies = (self::$modelClass)::skip($skip)->take(1000)->get(); //->pluck('title', 'id')->toArray();
        }
        // dd($taxonomies);

        $total = count($taxonomies);

        $bar ? $bar->start($total) : null; 

        foreach($taxonomies as $taxonomy) {

            if (isset($taxonomy->id))
            {
                self::bulkUpdateItemsTaxonomyArray($taxonomy->id, $filters, $deletePreviousData);
                print 'Updated taxonomy ' .  $taxonomy->id . ' - ' . $taxonomy->title . ' - ' . $taxonomy->taxonomy_url . "\n";
            }
            else
            {
                self::bulkUpdateItemsTaxonomyArray($taxonomy, $filters, $deletePreviousData);
                print 'Updated taxonomy id ' .  $taxonomy . "\n";
            }

            sleep(2);
            //$bar ? $bar->advance() : null; 
        }
        return $taxonomies; 
    }

    public static function bulkUpdateItemsTaxonomyArray($taxonomyId, $filters = [], $deletePreviousData = false, $retries = 0) 
    {
        $maxRetries = 3;

        $taxonomy = (self::$modelClass)::find($taxonomyId);

        if(empty($taxonomy)) {
            throw new ApplicationException('Taxonomy ' . $taxonomyId . ' not found!');
        }

        $esItemsBulkIndex = Config::get('nextico.structure::current_items_bulk_index_name');
        $esItemsBulkType = Config::get('nextico.structure::current_items_type_name');

        if(!self::$esItems) {
            self::$esItems = EsItems::instance($esItemsBulkIndex, $esItemsBulkType);
        }

        if($deletePreviousData) {

            $deleteRequest = [
                'index' => $esItemsBulkIndex, 
                'type' => $esItemsBulkType, 
                'conflicts' => 'proceed',
                'refresh' => true, // force the engine to wait for ES to aknowledge the update
                'body' => [
                    'query' => [
                        'bool' => [
                            'filter' => [
                                [
                                    'term' => [
                                        "taxonomy_ids" => $taxonomy->id
                                    ],
                                ],
                            ]
                        ]
                    ], 
                    'script' => [
                        'inline' => 'ctx._source.taxonomy_ids.remove(ctx._source.taxonomy_ids.indexOf(' . $taxonomy->id . '))'
                    ]
                ]
            ];

            if(!empty($filters)) {
                $deleteRequest['body']['query']['bool']['filter'] = array_merge($deleteRequest['body']['query']['bool']['filter'], $filters);
            }
            
            try {
                $results = self::$esItems->esClient->updateByQuery($deleteRequest);

                
    
                if($results['total'] != $results['updated']) {
                    dd('Delete Error for TX ' . $taxonomy->id, $results);
                }
            }
            catch(\Exception $ex) {
                trace_log($ex->getMessage()); 
            }
            
        }


        // prepare the query for matching and adding the new field
        $taxonomySearchParams = self::getTaxonomyConfig($taxonomy);

        // don't taxonomise with an empty query 
        $advancedSearchQuery = trim($taxonomySearchParams['advancedSearchQuery']);

        $updateRequest['index'] = $esItemsBulkIndex; 
        $updateRequest['type'] = $esItemsBulkType; 

        // if we don't have an advanced search query, check if we have children and use all their items as the current taxonomy items 
        if(empty($advancedSearchQuery)) {
            $taxonomyChildren = self::getTaxonomyChildren($taxonomyId);
            if(!empty($taxonomyChildren)) {

                $updateRequest['body']['query']['bool'] = [
                    'must_not' => [
                        [
                            'exists' => [
                                'field' => 'deleted_at',
                            ],
                        ],
                    ],
                    'must' => [
                        [
                            'match_all' => new stdClass,
                        ],
                    ],
                    'filter' => [
                        [
                            "term" => [
                                "layer_1" => 1
                            ]
                        ], 
                        [
                            'terms' => [
                                'taxonomy_ids' => $taxonomyChildren,
                            ],
                        ],
                    ],
                ];
            }
            else {
                return false;
            }
        }
        else {
            $updateRequest = self::prepareSearchParamsAdvanced($taxonomySearchParams, true);
        }
        
        if(!empty($filters)) {
            $updateRequest['body']['query']['bool']['filter'] = array_merge($updateRequest['body']['query']['bool']['filter'], $filters);
        }
        
        // Utils::dd($updateRequest); 
        
        $updateRequest['conflicts'] = 'proceed';
        $updateRequest['refresh'] = true; // force the engine to wait for ES to aknowledge the update

        $updateRequest['body']['script'] = [
            'inline' => 'ctx._source.taxonomy_ids.add(' . $taxonomy->id . ')',
        ];

        // Utils::pp($updateRequest); 

        try {
            $results = self::$esItems->esClient->updateByQuery($updateRequest);

            if($results['total'] != $results['updated']) {
                dd('Insert Error for TX ' . $taxonomy->id, $results);
            }
        }
        catch(\Exception $ex) {
            trace_log($ex->getMessage()); 
        }
    }

    public static function getTaxonomyConfig($taxonomy, $configId = null, $hash = null) 
    {
        
        if(empty($taxonomy)) {
            throw new ApplicationException('Invalid Taxonomy');
        }

        $processedConfigData = self::processTaxonomyConfig($taxonomy, $configId, $hash);
        $configData = array_get($processedConfigData, 'configData');

        $query = self::cleanQuery(array_get($configData, 'query', ''));
        $keywords = array_get($configData, 'kw', []);
        $keywordsChecked = array_get($configData, 'kwc', []);
        $advancedSearchQuery = $processedConfigData['advancedSearchQuery'];

        if(!empty($keywordsChecked)) {
            $keywordsSelected = array_intersect_key($keywords, array_flip($keywordsChecked));
        }
        else {
            $keywordsSelected = $keywords;
        }
        $data = compact('query', 'keywordsSelected', 'advancedSearchQuery');

        return $data;
    }

    public static function cleanQuery($query) {
        $query = preg_replace('#[^\w-]{1}#i', ' ', $query);
        $query = strtolower(preg_replace('#\s+#i', ' ', $query)); 
        return $query;
    }

    public static function processTaxonomyConfig($taxonomy, $configId = null, $hash = null, $prioritiseLive = true) 
    {

        $query = $taxonomy->title;
        $advancedSearchQuery = str_replace(' ', ' OR ', trim($taxonomy->title));
        $kw = $taxonomy->keywords->pluck('title')->toArray();
        $kwc = array_keys($kw);

        $taxonomyDefaultConfigData = compact('query', 'advancedSearchQuery', 'kw', 'kwc');

        // see if we have a hash config and override the default config 
        $dbConfigData = [];

        $baseQuery = TaxonomyConfigModel::where('taxonomy_id', $taxonomy->id)->orderBy('updated_at', 'DESC');

        // if we have a $configId and hash
        if($configId && $hash) {
            $baseQuery->where('id', $configId)->where('hash', $hash); 
        }
        // else get the last updated config that is live 
        elseif($prioritiseLive) {
            $baseQuery->where('config_live', 1);
        }

        $taxonomyConfigModel = $baseQuery->first();

        // if we specified a configId or hash and didn't find the taxonomy config, redirect to the taxonomy main page 
        if(!empty($taxonomyConfigModel)) {
            $dbConfigData = $taxonomyConfigModel->config_data;
            $advancedSearchQuery = $taxonomyConfigModel->advanced_search_query;
        }
        else {
            $advancedSearchQuery = '';
        }

        if(!empty($dbConfigData)) {
            $configData = $dbConfigData;
            
        }
        else {
            $configData = $taxonomyDefaultConfigData;
        }
        
        $data = compact('taxonomyConfigModel', 'dbConfigData', 'taxonomyDefaultConfigData', 'configData', 'advancedSearchQuery');
        
        return $data;

    }

    public static function prepareSearchParamsAdvanced($params = [], $limitToLayer1 = false) 
    {
        $esItemsBulkIndex = Config::get('nextico.structure::current_items_bulk_index_name');
        $esItemsBulkType = Config::get('nextico.structure::current_items_type_name');
        $advancedSearchQuery = $params['advancedSearchQuery'];

        $searchParams = [
            'index' => $esItemsBulkIndex, 
            'type' => $esItemsBulkType, 
            'body' => [
                'query' => [
                    'bool' => [
                        'filter' => [
                            [
                                'term' => [
                                    "layer_1" => 1
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        if(!empty($advancedSearchQuery)) {
            $searchParams['body']['query']['bool']['must']['query_string'] = [
                'default_operator' => 'AND',
                'query' => $advancedSearchQuery,
                'fields' => [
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
                ],
            ];
        }

        return $searchParams;
    }

    public static function prepareSearchParams($title = '', $keywords = []) 
    {
        
        $esItemsBulkIndex = Config::get('nextico.structure::current_items_bulk_index_name');
        $esItemsBulkType = Config::get('nextico.structure::current_items_type_name');

        if(empty($keywords)) {
            $keywords = [];
        }

        $title = trim($title);
        
        /**** generic search algo ****/
        $queryString = $title . ' ' . implode(' ', $keywords);
        $queryArray = explode(' ', $queryString);

        $wildcards = [];
        $queryKeywords = [];

        foreach($queryArray as $keyword) {
            $keyword = trim($keyword);
            $keyword = ltrim($keyword, '*');

            if(empty($keyword)) {
                continue;
            }
            if(strpos($keyword, '*') !== false) {
                $wildcards[] = $keyword;
            }
            else {
                $queryKeywords[] = $keyword;
            }
        }

        $queryKeywords = array_unique($queryKeywords); 
        $wildcards = array_unique($wildcards);

        $queryString = implode(' ', $queryKeywords);

        $esBoolQueryArray = [
            'should' => [
                [
                    "multi_match" => [
                        "query" => $queryString,
                        "fields" => [
                            "title",
                            "abstract^3",
                            "extracted_abstract^3"
                        ],
                        "type" => 'most_fields'
                    ],
                ]
            ],
            "minimum_should_match" => 1, // set this manually to 1, since in some context it defaults to 0
            'filter' => [
                'term' => [
                    'layer_1' => 1
                ]
            ]
        ];

        if(!empty($wildcards)) {
            foreach($wildcards as $wildcard) {

                $esBoolQueryArray['should'][] = [
                    'wildcard' => [
                        'title' => [
                            'value' => $wildcard /*, 'boost' => 2 /**/
                        ]
                    ],
                ];
                $esBoolQueryArray['should'][] = [
                    'wildcard' => [
                        'abstract' => $wildcard,
                    ],
                ];
                $esBoolQueryArray['should'][] = [
                    'wildcard' => [
                        'extracted_abstract' => $wildcard,
                    ],
                ];
            }
        }
       
        $queryString = $title;

        // build keyword expressions from title 

        $titleKeywords = array_unique(explode(' ', $title));
        $titleKeywordsExpressions = []; 

        foreach($titleKeywords as $k => $v) {
            if(strlen($v) < 4) {
                unset($titleKeywords[$k]);
            }
        }

        foreach($titleKeywords as $k => $v) {
            unset($titleKeywords[$k]);

            foreach($titleKeywords as $kk => $vv) {
                $titleKeywordsExpressions[] = strtolower($v . ' ' . $vv);
            }
        }

        //dd($titleKeywordsExpressions); 
        $keywords = array_unique(array_merge($keywords, $titleKeywordsExpressions));

        $queryKeywords = '';
        $matchPhraseKeywords = [];
        $matchPhrasePrefixKeywords = [];

        foreach($keywords as $kk => $keyword) {
            $keyword = trim($keyword);

            // replace * inside the expression 
            $keyword = str_replace('* ', ' ', $keyword);

            // if we have more words in this keyword we want to set it as matchPhrase
            if(strpos($keyword, ' ') > 0) {

                // if we have a wildecard at the end, set this to the matchPhrasePrefix array 
                if(strpos($keyword, '*') !== false) {
                    $keyword = str_replace('*', '', $keyword);
                    $matchPhrasePrefixKeywords[] = $keyword;
                }
                else {
                    $matchPhraseKeywords[] = $keyword;
                }
            }
            $queryString .= ' ' . $keyword;
        }

        $queryString = implode(' ', array_unique(explode(' ', $queryString)));
        
        //dd($queryString, $matchPhraseKeywords, $matchPhrasePrefixKeywords);


        $matchCount = 1;

        if(!empty($matchPhraseKeywords)) {
            foreach($matchPhraseKeywords as $matchPhraseKeyword) {
                $esBoolQueryArray['should'][] = [
                    "match_phrase" => [
                        "title" => $matchPhraseKeyword
                    ]
                ];
                $esBoolQueryArray['should'][] = [
                    "match_phrase" => [
                        "abstract" => $matchPhraseKeyword
                    ]
                ];
                $esBoolQueryArray['should'][] = [
                    "match_phrase" => [
                        "extracted_abstract" => $matchPhraseKeyword
                    ]
                ];

                $matchCount += 3;
            }
        }

        if(!empty($matchPhrasePrefixKeywords)) {
            foreach($matchPhrasePrefixKeywords as $matchPhraseKeyword) {
                $esBoolQueryArray['should'][] = [
                    "match_phrase_prefix" => [
                        "title" => $matchPhraseKeyword
                    ]
                ];
                $esBoolQueryArray['should'][] = [
                    "match_phrase_prefix" => [
                        "abstract" => $matchPhraseKeyword
                    ]
                ];
                $esBoolQueryArray['should'][] = [
                    "match_phrase_prefix" => [
                        "extracted_abstract" => $matchPhraseKeyword
                    ]
                ];

                $matchCount += 3;
            }
        }
         
        //$esBoolQueryArray['minimum_should_match'] = intval(($matchCount / 5));
        //$esBoolQueryArray['minimum_should_match'] = '10%';
        
        //dd($esBoolQueryArray); 
        //$pregMatchString = '#\b(' . implode('|', $matchKeywords) . ')\b#i';
        
        
        
        $searchParams = [
            'index' => $esItemsBulkIndex, 
            'type' => $esItemsBulkType, 
            'body' => [
                'query' => [
                    'bool' => $esBoolQueryArray,
                ]
            ]
        ];

        //dd($searchParams['body']); 
        //die(json_encode($searchParams['body'], JSON_PRETTY_PRINT)); 
        
        return $searchParams;
    }

    /**
     * Method to dynamically convert existing search queryies 
     * to the advanced query versions 
     */
    public static function convertTaxonomySearchParamsToAdvancedQuery($title = '', $keywords = []) 
    {
        $searchParams = self::prepareSearchParams($title, $keywords);

        if(isset($searchParams['body']['query']['bool'])) {
            $queryParams = $searchParams['body']['query']['bool']['should'];
            
            $queryParts = [];
            $keywordsStr = '';
            $keywords = [];
            $expressions = [];

            foreach($queryParams as $queryParamsArray) {
                if(isset($queryParamsArray['multi_match']['query'])) {
                    $queryParts = array_merge($queryParts, explode(' ', $queryParamsArray['multi_match']['query']));
                }
                elseif(isset($queryParamsArray['wildcard']['title']['value'])) {
                    $queryParts[] = $queryParamsArray['wildcard']['title']['value'];
                }
                elseif(isset($queryParamsArray['match_phrase']['title'])) {
                    $queryParts[] = '"' . $queryParamsArray['match_phrase']['title'] . '"';
                }
                elseif(isset($queryParamsArray['match_phrase_prefix']['title'])) {
                    $queryParts[] = '(' . str_replace(' ', ' AND ', $queryParamsArray['match_phrase_prefix']['title']) . '*)';
                }   
            }
        }
        
        $query = implode(' OR ', $queryParts);

        return $query;
    }

}