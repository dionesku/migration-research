<?php namespace Nextico\Crawler\Controllers;

use Nextico\Crawler\Models\Article as ArticleModel;
use Backend\Classes\Controller;
use BackendMenu;
use Vdomah\Excel\Classes\Excel;
use October\Rain\Support\Collection;

require_once __DIR__ . '/../classes/Textrazor/TextRazor.php';

class Articles extends Controller
{
    public $implement = [        'Backend\Behaviors\ListController',        'Backend\Behaviors\FormController'    ];
    
    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';

    public $requiredPermissions = [
        'manage_articles' 
    ];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Nextico.Crawler', 'main-menu-item', 'side-menu-item');
        
    }
    
    public function onImport() {
        
        // import citizenship-studies-1997-2017.xlsx
        //$this->importArticlesFromFile('citizenship-studies-1997-2017.xlsx');
        
        // import ethnic-and-racial-studies-1978-2017.xlsx
        //$this->importArticlesFromFile('ethnic-and-racial-studies-1978-2017.xlsx');
        
        return;
        
    }
    
    public function callTextRazor() {
        
        TextRazorSettings::setApiKey('6a5c2d3032da43a6773ad033585d9e3ead4f25c597037fc557363161');

        $text = 'Islam generally, and Muslim immigrant communities in particular, have recently been targeted for criticism by Western academics and in popular Western media. This article explores the substance of these criticisms and weighs them against the beliefs and practices of Muslim immigrants in Western liberal democracies. The article addresses three distinct questions. First, what sorts of cultural adaptations is it reasonable for liberal democratic states and societies to expect immigrants to make, and what kinds of adaptation is it unreasonable to demand? Second, how vulnerable are Islamic beliefs and practices to the criticisms commonly leveled against them in the name of liberal democracy and gender equality? Finally, how strong are the parallels between the claims for political recognition and accommodation that issue from immigrant cultural communities and the claims for recognition and inclusion that issue from groups that have historically been marginalized within liberal democratic societies? Although the authors do not dismiss the notion that there may be tensions between the core commitments of liberal democratic societies and some Islamic practices, they conclude that these tensions are exaggerated by Western writers. Muslim communities generally pose no greater challenge to liberal societies than do other religious and immigrant communities. Western writers should be chary of rejecting their claims to toleration and accommodation too swiftly.';

        $textrazor = new TextRazor();

        //$textrazor->addExtractor('entailments');
        //$textrazor->addExtractor('topics');
        //$textrazor->addExtractor('entities');
        $textrazor->addExtractor('words');

        $response = $textrazor->analyze($text);
        
        $collection = new Collection($response['response']);
        
        print_r($collection->toArray()); 
        
        exit();
        
        if (isset($response['response'])) {
            dd($response['response']); 
        }
        
    }
    
    public function syncArticlesFromDb() {

        ini_set('max_execution_time', 1800);
        
        $count = 0;
        
        ArticleModel::chunk(200, function($articles) use(&$count) {
            
            foreach($articles as $article) {
                $article->save();
                $count++;
            }
            sleep(2);
        });
        
        return '<h1>Articles Synced ' . $count . '</h1>';

    }
    
    public function importArticlesFromFile($fileName) {
        
        $filePath = base_path() . '/storage/app/media/import/' . $fileName;
        
        Excel::excel()->load($filePath, function($reader) {

            // Getting all results
            $results = $reader->get()->toArray()[0];
            //$results = array_slice($results[0], 1, 10, true); 
            
            foreach($results as $row) {

                
                if(isset($row['title'])) {
                    $articleData = [
                        'title' => $row['title'], 
                        'abstract_text' => isset($row['abstract']) ? $row['abstract'] : '', 
                        'doi_code' => isset($row['doi']) ? $row['doi'] : '',
                    ];
                    
                    if(isset($articleData['doi_code']) && !empty($articleData['doi_code'])) {
                        $articleModel = ArticleModel::firstOrCreate(['doi_code' => $articleData['doi_code']]);
                    }
                    elseif(isset($articleData['original_url']) && !empty($articleData['original_url'])) {
                        $articleModel = ArticleModel::firstOrCreate(['original_url' => $articleData['original_url']]);
                    }
                    else {
                        $articleModel = new ArticleModel;
                    }

                    $articleModel->fill($articleData);
                    $articleModel->save();
                }

            }

        });
        
        
    }
}
