<?php namespace Nextico\Crawler\Controllers;

use Backend\Classes\Controller;
use BackendMenu;
use Config;
use Elasticsearch\ClientBuilder;
use Vdomah\Excel\Classes\Excel;
use Nextico\Crawler\Models\Keyword as KeywordModel;
use Nextico\Crawler\Models\Taxonomy as TaxonomyModel;

class Taxonomies extends Controller
{
    public $implement = [        
        'Backend\Behaviors\ListController',        
        'Backend\Behaviors\FormController', 
        'Backend\Behaviors\RelationController' 
    ];
    
    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';
    public $relationConfig = 'config_relation.yaml';

    public $requiredPermissions = [
        'manage_taxonomies' 
    ];
    
    public $articles;
    public $title;
    public $esClient;

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Nextico.Crawler', 'main-menu-item', 'side-menu-item2');
        
        $this->esClient = ClientBuilder::create()->setHosts(Config::get('elasticsearch.db.hosts'))->build();
        
    }
    
    public function update($id) {
        
        $this->articles = [];
        
        $taxonomy = TaxonomyModel::find($id);
        if(!empty($taxonomy)) {
            $this->title = $taxonomy->title;
            $this->articles = $this->getTaxonomyArticles($taxonomy->title, $taxonomy->keywords->pluck('title')->toArray());
        }
        
        parent::update($id);
        
    }
    
    public function onImport() {
        
        $this->importTaxonomiesFromFile('CM-TAXONOMY-1.3.xlsx');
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
            'index' => 'articles', 
            'type' => 'article', 
            'size' => $pageSize, 
            'body' => [
                'query' => [
                    'multi_match' => [
                        'query' => $queryString,
                        'fields' => [ 'title^3', 'abstract_text' ]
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
            
            $availableSheets = [1, 2, 3];
            
            foreach($availableSheets as $sheetId) {
                $results = $reader->get()->toArray()[$sheetId];

                foreach($results as $row) {

                    if(isset($row[1]) && !empty($row[1])) {

                        $taxonomyData = [];
                        $taxonomyModel = TaxonomyModel::firstOrCreate(['title' => $row[1]]);

                        $keywords = [];
                        for($k = 2; $k < count($row); $k++) {
                            
                            if(!empty($row[$k])) {
                                $kTitle = strtolower($row[$k]);
                                $keyword = KeywordModel::firstOrCreate(['title' => $kTitle]);
                                $keyword->title = $kTitle;
                                $keyword->save();

                                $keywords[] = $keyword;
                            }
                        }
                        $taxonomyModel->keywords = $keywords;

                        $taxonomyModel->save();
                    }


                }
            }
        });
        
        
    }
}
