<?php namespace Nextico\Structure\Controllers;

use Cache;
use Backend\Classes\Controller;
use BackendMenu;
use phpQuery;
use Nextico\Structure\Models\Expert as ExpertModel;
use Nextico\Structure\Models\Keyword as KeywordModel;

class Experts extends Controller
{
    public $implement = [        'Backend\Behaviors\ListController',        'Backend\Behaviors\FormController'    ];
    
    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';

    public $requiredPermissions = [
        'manage_experts' 
    ];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Nextico.Structure', 'main-menu-item3');
    }

    public function crawlImiscoeSiteForExperts() 
    {
        
        ini_set('max_execution_time', 1800);
        
        $baseUrl = 'https://www.imiscoe.org/index.php?option=com_civicrm&task=civicrm/profile&Itemid=266&option=com_civicrm&Itemid=266&reset=1&force=1&gid=24&crmPID=[[pageId]]';
        $startPage = 1;
        $endPage = 10;
        $articlesUrls = [];

        $urlsListCacheKey = 'imiscoe_urls-' . $startPage . '-' . $endPage;

        //Cache::forget($urlsListCacheKey);

        $articlesUrls = Cache::remember($urlsListCacheKey, 1000, function() use($baseUrl, $startPage, $endPage) {

            $articlesUrls = [];

            for($page = $startPage; $page <= $endPage; $page++) {
                $url = str_replace('[[pageId]]', $page, $baseUrl);
                
                phpQuery::newDocumentFile($url);
                $articlesPage = pq('.crm-search-results table tr[class*="-row"] a');
    
                foreach($articlesPage as $k => $article) {
                    $article = pq($article);
                    $href = $article->attr('href');
                    $articlesUrls[] = 'https://www.imiscoe.org' . $href;    
                }

            }

            return $articlesUrls;
        });

        $itemParseConfig = [
            'first_name' => '#row-first_name .content a',
            'middle_name' => '#row-middle_name .content a',
            'last_name' => '#row-last_name .content a',
            'city' => '#row-city_Primary .content a',
            'country' => '#row-country_Primary .content a',
            'current_employer' => '#row-current_employer .content a',
            'function' => '#row-custom_61 .content a',
            'discipline' => '#row-custom_62 .content a',
            'biography' => '#row-custom_63 .content a',
            'projects' => '#row-custom_76 .content a',
            'url' => '#row-custom_75 .content a',
            'keywords' => '#row-custom_64 .content a',
        ];

        $expertsData = [];

        foreach($articlesUrls as $expertUrl) {

            $urlData = parse_url($expertUrl);
            parse_str($urlData['query'], $queryData);
            $imiscoeId = $queryData['id'];
            $expertCacheKey = 'expert-' . $imiscoeId;
            $keywords = [];


            $expertData = Cache::remember($expertCacheKey, 1000, function() use($expertUrl, $itemParseConfig, $imiscoeId) {

                phpQuery::newDocumentFile($expertUrl);
                $expertData = [];                

                foreach($itemParseConfig as $k => $v) {
                    if($k == 'keywords') {
                        $text = strtolower(pq($v)->text());
                        $expertData['expertKeywordsData'] = explode("\n", trim($text));
                    }
                    elseif($k == 'discipline') {
                        $expertData[$k] = str_replace("\n", ", ", trim(pq($v)->text()));                        
                    }
                    else {
                        $expertData[$k] = pq($v)[0]->text();
                    }
                }
                $expertData['imiscoe_url'] = $expertUrl;
                $expertData['imiscoe_id'] = $imiscoeId;

                return $expertData;
            });

            $expertData['discipline'] = str_replace("\n", ", ", trim($expertData['discipline'])); 

            // create or update expert 
            $expertModel = ExpertModel::firstOrCreate(['imiscoe_id' => $expertData['imiscoe_id']], $expertData);

            if(!empty($expertData['expertKeywordsData'])) {
                foreach($expertData['expertKeywordsData'] as $kId => $kText) {
                    $keywords[$kId] = KeywordModel::firstOrCreate(['title' => $kText], ['title' => $kText])->id;
                }
                $expertModel->keywords()->sync($keywords);
            }

        }

        dd($articlesUrls);

    }
}
