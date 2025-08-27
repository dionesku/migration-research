<?php namespace Nextico\Structure\Controllers;

use Backend\Classes\Controller;
use BackendMenu;
use Config;
use Elasticsearch\ClientBuilder;
use Vdomah\Excel\Classes\Excel;
use Nextico\Structure\Classes\Taxonomies as TaxonomiesClass;
use Nextico\Structure\Classes\Utils;
use Nextico\Structure\Models\Keyword as KeywordModel;
use Nextico\Structure\Models\Taxonomy as TaxonomyModel;
use Nextico\Structure\Models\TaxonomyConfig as TaxonomyConfigModel;

class Taxonomies extends Controller
{
    public $implement = [        
        'Backend\Behaviors\ListController',        
        'Backend\Behaviors\FormController', 
        'Backend\Behaviors\RelationController', 
        'Backend\Behaviors\ReorderController'
    ];
    
    public $formConfig = 'config_form.yaml';
    public $relationConfig = 'config_relation.yaml';
    public $reorderConfig = 'config_reorder.yaml';
    
    public $listConfig = [
        'topics' => 'config_list.yaml',
        'disciplines' => 'config_list.yaml',
        'methods' => 'config_list.yaml',
        'geographies' => 'config_list.yaml',
    ];

    public $requiredPermissions = [
        'manage_taxonomies' 
    ];
    
    public $articles;
    public $title;
    public $esClient;

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Nextico.Structure', 'main-menu-item4');
        
        $this->esClient = ClientBuilder::create()->setHosts(Config::get('elasticsearch.db.hosts'))->build();
        
    }
    
    public function update($id) {
        
        $this->articles = [];
        
        $taxonomy = TaxonomyModel::find($id);
        if(!empty($taxonomy)) {
            $this->title = $taxonomy->title;
            //$this->articles = $this->getTaxonomyArticles($taxonomy->title, $taxonomy->keywords->pluck('title')->toArray());
        }
        
        parent::update($id);
        
    }
    
    public function onImport() {
        
        $this->importTaxonomiesFromFile('TAXONOMY-FINAL-DELIVERABLE.xlsx');
        return;
    }
    
    public function onPreviewTaxonomyArticles() {
        
        $title = strtolower(post('Taxonomy.title')); 
        $keywords = post('Taxonomy.keywords');
        
        $articles = $this->getTaxonomyArticles($title, $keywords);

        $this->articles = $articles;
        $this->title = post('Taxonomy.title');
        
        return ['#taxonomy-articles-preview-holder' => self::makePartial('taxonomy-es-preview', compact('articles', 'title'))];       
        
    }
    
    public function getTaxonomyArticles($title = '', $keywords = []) {
        
        if(empty($keywords)) {
            $keywords = [];
        }
        $queryData = array_merge([$title], $keywords);
        $queryString = implode(' ', $queryData);
        
        $matchKeywords = [];
        $replaceKeywords = [];
        array_unshift($keywords, $title);
        
        foreach($keywords as $kk => $keyword) {
           $matchKeywords = array_merge($matchKeywords, preg_split('#[\W]+#i', $keyword));
        }
        
        $matchKeywords = array_filter($matchKeywords, function($item) {
            return strlen($item) > 2;
        });
        
        $pregMatchString = '#\b(' . implode('|', $matchKeywords) . ')\b#i';
        
        $pageSize = 100;
        
        $searchParams = [
            'index' => 'items', 
            'type' => 'item', 
            'size' => $pageSize, 
            'body' => [
                'query' => [
                    'multi_match' => [
                        'query' => $queryString,
                        'fields' => [ 'title^3', 'abstract^3', 'original_abstract^3' ]
                    ]
                ]
            ]
        ];
        
        $articles = $this->esClient->search($searchParams);
        
        foreach($articles['hits']['hits'] as $k => $article) {
            if(isset($article['_source']['doi_code']) && !empty($article['_source']['doi_code'])) {
                $article['_source']['href'] = 'https://doi.org/' . $article['_source']['doi_code'];
            }
            else {
                $article['_source']['href'] = '#';
            }
            
            if(isset($article['_source']['abstract_text']) && !empty($article['_source']['abstract_text'])) {
                
                preg_match_all($pregMatchString, $article['_source']['title'], $matches); 
                if(!empty($matches[1])) {
                    foreach($matches[1] as $kk => $keyword) {
                        $article['_source']['title'] = preg_replace('#\b' . $keyword . '\b#', '<span style="background: #ff0;">' . $keyword . '</span>', $article['_source']['title']);
                    }
                }
                
                $abstractText = strip_tags($article['_source']['abstract_text']);
                
                preg_match_all($pregMatchString, $abstractText, $matches); 
                if(!empty($matches[1])) {
                    foreach($matches[1] as $kk => $keyword) {
                        $abstractText = preg_replace('#\b' . $keyword . '\b#', '<span style="background: #ff0;">' . $keyword . '</span>', $abstractText);
                    }
                }
                $article['_source']['abstract_text'] = $abstractText;
            }
            
            $articles['hits']['hits'][$k] = $article;
        }
        
        return $articles;
        
    }
    
    public function importTaxonomiesFromFile($fileName) {
        
        $filePath = base_path() . '/storage/app/media/import/' . $fileName;
        
        Excel::excel()->load($filePath, function($reader) use($filePath) {
            
            $worksheetList = $reader->listWorksheetNames($filePath);
            //dd($worksheetList); 
            
            // Getting all results
            
            $availableSheets = [
                1 => [
                    'type' => 1, 
                    'top_level_taxonomy' => 'MIGRATION PROCESSES', 
                ], 
                2 => [
                    'type' => 1, 
                    'top_level_taxonomy' => 'MIGRATION CONSEQUENCES (FOR MIGRANTS, SENDING & RECEIVING COUNTRIES)', 
                ], 
                3 => [
                    'type' => 1, 
                    'top_level_taxonomy' => 'MIGRATION GOVERNANCE', 
                ], 
                4 => [
                    'type' => 1, 
                    'top_level_taxonomy' => 'CROSS-CUTTING TOPICS IN MIGRATION RESEARCH', 
                ], 
                5 => [
                    'type' => 2, 
                    'top_level_taxonomy' => 'DISCIPLINES',
                ], 
                6 => [
                    'type' => 3, 
                    'top_level_taxonomy' => 'METHODS',
                ], 
                7 => [
                    'type' => 4, 
                    'top_level_taxonomy' => 'GEOGRAPHIES',
                ],
            ];
            
            // remove header rows (and others if necessary) 
            $skipRows = array_flip([0, 1]);
            
            // remove columns that don't match the taxonomy of keywords 
            $skipColumns = array_flip([2]);
            
            foreach($availableSheets as $sheetId => $sheetParams) {

                $sheet = $reader->getSheet($sheetId);
                $sheetArray = $sheet->toArray();
                //$sheetArray = array_slice($sheet->toArray(), 0, 5, true);
                

                // if this is the type of taxonomy that has an extra top level, build it here 
                if(!empty($sheetArray)) {
                    $sheetArray = array_diff_key($sheetArray, $skipRows);
                }
                
                if(!empty($sheetArray)) {
                    if($sheetParams['top_level_taxonomy']) {
                        $topLevelTaxonomy = TaxonomyModel::firstOrCreate([
                            'type' => $sheetParams['type'],
                            'title' => $sheetParams['top_level_taxonomy'], 
                            'parent_id' => 0,
                        ]);
                    }
                    
                    foreach($sheetArray as $sheetRow) {
                        // reset row keys (columns) 
                        $sheetRow = array_merge(array_diff_key($sheetRow, $skipColumns), []);
                        
                        if(isset($sheetRow[0]) && !empty($sheetRow[0]) && isset($sheetRow[1]) && !empty($sheetRow[0])) {
                            
                            $levelOneParentID = $sheetParams['top_level_taxonomy'] 
                                    ? $topLevelTaxonomy->id 
                                    : 0;
                            
                            $levelOneTaxonomy = TaxonomyModel::firstOrCreate([
                                'type' => $sheetParams['type'],
                                'title' => $sheetRow[0], 
                                'parent_id' => $levelOneParentID,
                            ]);
                            
                            // if $levelOneTaxonomy was created, move down to $levelTwoTaxonomy
                            if($levelOneTaxonomy) {
                                $levelTwoTaxonomy = TaxonomyModel::firstOrCreate([
                                    'type' => $sheetParams['type'],
                                    'title' => $sheetRow[1], 
                                    'parent_id' => $levelOneTaxonomy->id,
                                ]);
                                
                                // if $levelTwoTaxonomy was created, this is the final level, so add the keywords to it
                                if($levelTwoTaxonomy) {
                                    $keywords = [];
                                    for($k = 2; $k < count($sheetRow); $k++) {

                                        if(!empty($sheetRow[$k]) && !is_numeric($sheetRow[$k])) {
                                            $kTitle = strtolower($sheetRow[$k]);
                                            $keyword = KeywordModel::firstOrCreate(['title' => $kTitle]);
                                            $keyword->title = $kTitle;
                                            $keyword->save();

                                            $keywords[] = $keyword;
                                        }
                                    }
                                    $levelTwoTaxonomy->keywords = $keywords;

                                    $levelTwoTaxonomy->save();
                                }
                                
                            }

                        }

                    }

                }

            }
        });
        
        
    }
    
    /**
     * Convert all taxonomy titles to title case
     */
    public function fixTaxonomiesCase() {
        
        $items = TaxonomyModel::all();
        
        foreach($items as $item) {
            $item->title = ucwords(strtolower($item->title), " \t\r\n\f\v(-\/");
            $item->save();
        }
        
        return "Taxonomies converted to title case!";
    }
    
    /**
     * Method to allow filtering the list items in the backend by type 
     * to have them listed as separate views 
     * 
     * @param object $query query builder instance
     * @param string $listName one of the names from the list of taxonomy types 
     */
    public function listExtendQuery($query, $listName = null)
    {
        $type = null;
        
        switch($listName) {
            
            case 'topics': 
                $type = 1;
                break;
            
            case 'disciplines': 
                $type = 2;
                break;
            
            case 'methods': 
                $type = 3;
                break;
            
            case 'geographies': 
                $type = 4;
                break;

        }
        if(!empty($type)) {
            $query->where('type', $type); 
        }
    }

    public static function convertSearchKeywordsToAdvancedQueries() 
    {
        $taxonomyConfigs = TaxonomyConfigModel::all();

        // $tc = TaxonomyConfigModel::where('taxonomy_id', 11)->where('config_live', 1)->first();
        // $t = TaxonomyModel::find($tc->taxonomy_id);
        // $configData = TaxonomiesClass::getTaxonomyConfig($t, $tc->id, $tc->hash);
        //$advancedSearchQuery = TaxonomiesClass::convertTaxonomySearchParamsToAdvancedQuery($configData['query'], $configData['keywordsSelected']); 

        $taxonomyConfigs = TaxonomyConfigModel::all();

        foreach($taxonomyConfigs as $taxonomyConfig) {
            $taxonomy = TaxonomyModel::find($taxonomyConfig->taxonomy_id);
            $configData = TaxonomiesClass::getTaxonomyConfig($taxonomy, $taxonomyConfig->id, $taxonomyConfig->hash);

            $advancedSearchQuery = TaxonomiesClass::convertTaxonomySearchParamsToAdvancedQuery($configData['query'], $configData['keywordsSelected']);
            $taxonomyConfig->advanced_search_query = $advancedSearchQuery;
            $taxonomyConfig->save();

            //Utils::dd($taxonomyConfig->taxonomy_id, $advancedSearchQuery);
        }
        Utils::dd('Done');
    }
    
    

}
