<?php namespace Nextico\Structure\Classes;

use October\Rain\Support\Facades\Config;
use October\Rain\Support\Facades\Flash;
use Nextico\Elasticsearch\Classes\EsItems;
use Nextico\Structure\Classes\Utils;
use stdClass;

class Scenarios 
{
    public $esClient;
    public $indexName = 'scenarios';
    public $typeName = 'item';
    
    public function __construct($config = []) 
    {

        $this->indexName = isset($config['indexName']) ? $config['indexName'] : Config::get('nextico.structure::scenarios.scenariosESIndex', 'scenarios');
        $this->typeName = isset($config['typeName']) ? $config['typeName'] : $this->typeName;

        $this->esClient = EsItems::instance($this->indexName, $this->typeName); 
    }


    public function getAdvancedSearchResults($inputParams = []) 
    {
        $queryFilters = [];
        $aggsFilters = [];

        $selectedTypeVariableConfig = $this->getTypeVariableConfig($inputParams);
        $wave = array_get($inputParams, 'waves', 1);

        $searchParams = [
            'index' => $this->indexName, 
            'type' => $this->typeName, 
            'body' => [
                //'from' => 170, 
                'size' => 1000,
                'track_scores' => false, 
                'sort' => [
                    'answer_scenario' => [
                        'order' => 'asc', 
                    ],
                    'answer_value' => [
                        'order' => 'asc', 
                    ],
                ], 
                'query' => [
                    'bool' => [
                        'must' => [
                            [
                                'match_all' => new stdClass,
                            ],
                        ],
                    ],
                ],
                
            ]
        ];
                    
 
        $itemsFilters = [
           
            'waves' => [
                'key' => 'waves', 
                'field' => 'answer_wave', 
                'size' => 5,
            ],
            'types' => [
                'key' => 'types', 
                'field' => 'answer_type', 
                'size' => 5,
            ],
            'variables' => [
                'key' => 'variables', 
                'field' => 'answer_variable', 
                'size' => 10,
            ],
            'expert_groups' => [
                'key' => 'expert_groups', 
                'field' => 'expert_group', 
                'size' => 20,
            ],
            'residence_in_eu_28' => [
                'key' => 'residence_in_eu_28', 
                'field' => 'residence_in_eu_28', 
                'size' => 5,
            ],
            'expert_experiences' => [
                'key' => 'expert_experiences', 
                'field' => 'expert_experience', 
                'size' => 20,
            ],
            'expert_academics' => [
                'key' => 'expert_academics', 
                'field' => 'expert_academics', 
                'size' => 20,
            ],
            'expert_regions' => [
                'key' => 'expert_regions', 
                'field' => 'expert_regions', 
                'size' => 20,
            ],
            'expert_years_cat' => [
                'key' => 'expert_years_cat', 
                'field' => 'expert_years_cat', 
                'size' => 20,
            ],

        ];

        $queryFilters = [
            [
                'range' => [
                    'answer_value' => [
                        'gte' => $selectedTypeVariableConfig['minValue'],
                        //'lte' => $selectedTypeVariableConfig['maxValue'],
                    ],
                ],
            ],
        ];

        foreach($itemsFilters as $k => $v) {

            if(isset($inputParams[$k]) && !empty($inputParams[$k])) {

                $queryFilters[$v['key']] = [
                    'terms' => [
                        $v['field'] => !is_array($inputParams[$k]) ? [$inputParams[$k]] : $inputParams[$k],
                    ],
                ];
            }

            $aggsFilters[$v['key']] = [
                'terms' => [
                    'field' => $v['field'],
                    'size'  => $v['size'],
                ], 
                'aggs' => [
                    'experts' => [
                        'cardinality' => [
                            'field' => 'expert_id',
                        ],
                    ],
                ],
            ];
        }

        

        $aggsQueriesParams = [];

        if(!empty($queryFilters)) {
            $searchParams['body']['query']['bool']['filter'] = array_values($queryFilters);
        }

        foreach($itemsFilters as $k => $v) {

            // create a clone of the current set of filters 
            $applyFilters = $queryFilters; 
            
            // remove the current filter from the aggregation, in order to get the counter for the other options from it; 
            // don't do it for taxonomies, where we need to intersect with the selected taxonomies 
            if(isset($applyFilters[$k])) {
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

            if(count($applyFilters)) {
                $aggsParams['body']['query']['bool']['filter'] = array_values($applyFilters);
            }

            $aggsParams['body']['aggs'] = [
                $k => $aggsFilters[$k]
            ];

            $aggsQueriesParams[$k] = $aggsParams;

        }

        // Utils::dd($searchParams);
        // Utils::dd($aggsQueriesParams); 
        
        $items = [
            'hits' => [
                'total' => 0,
                'hits' => [],
            ],
            'aggregations' => [],
        ];

        // dd($searchParams); 

        try {
            $items = $this->esClient->search($searchParams);
            $items = $this->processItems($items, $selectedTypeVariableConfig);

            foreach($aggsQueriesParams as $k => $v) { 
                $aggData = $this->esClient->search($v);
                $items['aggregations'][$k] = $this->processAggregationData($aggData['aggregations'][$k]['buckets'], 'experts');
            }
        }
        catch(\Elasticsearch\Common\Exceptions\BadRequest400Exception $ex) {
            $error = json_decode($ex->getMessage());
            $errorReason = $error->error->root_cause[0]->reason;

            Flash::error($errorReason);

            return false;
        }
        catch(\Exception $ex) {
            //$this->_dd($ex->getMessage());
            Flash::error($ex->getMessage());

            return false;
        }

        $items['expertsCount'] = $items['aggregations']['waves'][$wave];

        return $items;

    }
    

    /**
     * Process the aggregated results from the ES query and return the arrays of key/value pairs 
     * 
     * @param array $aggsData raw aggregations data from the ES query 
     * @param string $subAggregation wheather to use this particular cardinality instead of the top level aggregated value
     */
    public function processAggregationData($aggData = [], $subAggregation = null) 
    {
        $data = [];  
        foreach($aggData as $k => $v) {
            if($subAggregation !== null && array_key_exists($subAggregation, $v)) {
                $data[$v['key']] = $v[$subAggregation]['value'];
            }
            else {
                $data[$v['key']] = $v['doc_count'];
            }
            
        }

        return $data;
    }
        
    
    public function processItems($items, $selectedTypeVariableConfig = []) 
    { 
        $items['hits']['hits'] = collect($items['hits']['hits'])->filter(function($item) {
            return $item['_source']['answer_value'] != 'NA';
        })->values();

        $min = null;
        $max = null;
        $scenariosCount = [];
        $scenariosTotal = [];
        $scenariosMedians = [];
        $scenariosList = [];

        $configScenarios = Config::get('nextico.structure::scenarios.dataStructure.scenarios');
        $scenariosArray = collect($configScenarios)->pluck('label', 'id')->toArray(); 

        $dataRaw = $items['hits']['hits']->map(function($item, $key) use(&$min, &$max, &$scenariosCount, &$scenariosTotal, &$scenariosList, $scenariosArray) {

            $scenariokey = $scenariosArray[$item['_source']['answer_scenario']];
            $value = (float)$item['_source']['answer_value'];

            if($min === null || $min > $value) {
                $min = $value;
            }
            if($max === null || $max < $value) {
                $max = $value;
            }

            $scenariosCount[$scenariokey] = isset($scenariosCount[$scenariokey]) ? $scenariosCount[$scenariokey] + 1 : 1;
            $scenariosTotal[$scenariokey] = isset($scenariosTotal[$scenariokey]) ? $scenariosTotal[$scenariokey] + $value : $value;

            $scenariosList[$scenariokey] = $scenariokey;

            return [
                'answer_scenario' => $scenariokey, 
                'answer_value' => $value,
            ];

        })->toArray();
        
        // if we actually have a maxValue, filter the violin data by it
        $maxValue = array_get($selectedTypeVariableConfig, 'maxValue'); 
        if($maxValue !== null) {
            $dataRaw = collect($dataRaw)->filter(function($item) use($maxValue) {
                return $item['answer_value'] < $maxValue;
            })->toArray();
        }
        $dataRaw = array_values($dataRaw); 
        $items['scenarios_data_raw'] = $dataRaw;
       
        // override min and max with the manual settings from config if set
        $min = array_get($selectedTypeVariableConfig, 'minValue', $min);
        $max = array_get($selectedTypeVariableConfig, 'maxValue', $max);

        // adjust min and max by 15% of the range, so we have some space above and below on the chart 
        $range = $max - $min;
        $min -= $range * 0.05;
        $max += $range * 0.05;
        $items['scenarios_min_value'] = $min;
        $items['scenarios_max_value'] = $max;

        $mediansMin = null;
        $mediansMax = null;

        foreach($scenariosCount as $k => $v) {
            $value = round($scenariosTotal[$k] / $v, 2);
            $scenariosMedians[$k] = [
                'scenario' => $k, 
                'val' => $value,
            ];
            if($mediansMin === null || $mediansMin > $value) {
                $mediansMin = $value;
            }
            if($mediansMax === null || $mediansMax < $value) {
                $mediansMax = $value;
            }
        }

        // manually set the min and max of the bar chats values scale, so the items look in a decent range 
        $mediansMin -= $mediansMin * 0.04;
        $mediansMax += $mediansMax * 0.04;
        $items['scenarios_medians_min_value'] = $mediansMin;
        $items['scenarios_medians_max_value'] = $mediansMax;

        $items['scenarios_count'] = $scenariosCount;
        $items['scenarios_total'] = $scenariosTotal;
        $items['scenarios_medians'] = array_values($scenariosMedians);
        $items['scenarios_list'] = array_values($scenariosList);
        $items['scenarios_config'] = $configScenarios;

        return $items;
    }

    public function getTypeVariableConfig($inputParams) 
    {
        $selectedType = array_get($inputParams, 'types', 1);
        $selectedVariable = array_get($inputParams, 'variables', 1);
        $typeVariableConfig = Config::get('nextico.structure::scenarios.dataTypesSettings.' . $selectedType . '_' . $selectedVariable);

        $typeVariableConfig['minValue'] = $typeVariableConfig['min'];
        $typeVariableConfig['maxValue'] = $typeVariableConfig['max'];

        return $typeVariableConfig;
    }

    /**
     * Get the list of publishers 
     */
    public function getScenarioExpertGroups() 
    {
        $searchParams = [
            'index' => $this->indexName, 
            'type' => $this->typeName, 
            'body' => [
                'size' => '0', // don't return any items, just the aggregated counters 
                'aggs' => [
                    'uniq_expert_group_id' => [
                        'terms' => [
                            'field' => 'expert_group', 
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
        $results = $data['aggregations']['uniq_expert_group_id']['buckets'];
        $searchIds = collect($results)->keyBy('key')->toArray();
        
        $configEntities = Config::get('nextico.structure::scenarios.dataStructure.expert_groups');
        
        $expert_groups = array_intersect_key($configEntities, $searchIds);

        return $expert_groups;
    }

}