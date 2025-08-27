<?php namespace Nextico\Crawler\Controllers;

use Nextico\Crawler\Models\Article as ArticleModel;
use Nextico\Crawler\Models\Source as SourceModel;
use Nextico\Crawler\Classes\Common\Crawler as CommonCrawler;
use Nextico\Crawler\Classes\Common\HtmlCleaner as HtmlCleaner;
use Nextico\Structure\Models\ItemBase as ItemBaseModel;
use Backend\Classes\Controller;
use BackendMenu;
use Config;
use Cache;
use Flash;
use phpQuery;
use Redirect;
use Elasticsearch\ClientBuilder;
use October\Rain\Exception\ApplicationException;
use GuzzleHttp\Client as GuzzleClient;

class Sources extends Controller
{
    public $implement = [        
        'Backend\Behaviors\ListController',        
        'Backend\Behaviors\FormController'
    ];
    
    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';

    /** 
     * Elasticsearch instance 
     * @var type 
     */
    public $esClient; 
    
    /**
     * Default elasticsearch index 
     * @var type 
     */
    public $esIndex = 'articles';

    public $requiredPermissions = [
        'manage_sources' 
    ];

    public function __construct()
    {
        
        $this->esClient = ClientBuilder::create()->setHosts(Config::get('elasticsearch.db.hosts'))->build();
        
        parent::__construct();
        BackendMenu::setContext('Nextico.Crawler', 'main-menu-item');
    }

    public function getSourceById($sourceId = null) 
    {
        if(empty($sourceId) || !$source = SourceModel::find($sourceId)) {
            throw new ApplicationException('Invalid SourceID!');
        }
        return $source;
    }

    protected function onDuplicateSource($sourceId) 
    {
        $source = $this->getSourceById($sourceId);

        try {
            $newSource = $source->replicate();
            $newSource->save();
            return Redirect::to("backend/nextico/crawler/sources/update/" . $newSource->id);
        }
        catch(ApplicationException $ex) {
            throw new ApplicationException($ex->getMessage());
        }
    }

    protected function onPreviewSource($sourceId = null) 
    {

        $listUrl = $this->vars['listUrl'] = post('Source[list_url]');
        $listCrawlPattern = $this->vars['listParsePattern'] = post('Source[list_crawl_pattern]');
        $pageParameter = $this->vars['pageParameter'] = post('Source[page_parameter]');
        $startPageID = $this->vars['startPageID'] = post('Source[start_page_id]') ? post('Source[start_page_id]') : null;
        $endPageID = $this->vars['endPageID'] = post('Source[end_page_id]') ? post('Source[end_page_id]') : null;
        
        $processedArticles = $this->crawlArticlesList($listUrl, $listCrawlPattern, $pageParameter, $startPageID, $endPageID, post('Source[params]'));
 
        if($sourceId) {
            $numberOfItems = count($processedArticles);
            $sourceModel = SourceModel::find($sourceId);
            $sourceModel->number_of_items = $numberOfItems;
            $sourceModel->save();
        }

        return ['#source-preview-holder' => self::makePartial('source-preview', compact('listUrl', 'listParsePattern', 'processedArticles'))];

    }

    /**
     * Method to import items based on a given HTML source settings 
     * 
     * @param int $sourceId id of the source 
     * @param array $options list of potential overrides; useful when calling the method recursively 
     * @param bool $forceRefresh force re-crawl and import of urls already in the db 
     * @param object $output instance of the Symfony\Component\Console\Output\OutputInterface to allow generation of progress bars when running this from console 
     * 
     * @return void
     */
    public function onImportItems($sourceId, $options = [], $forceRefresh = false, $output = null) 
    {
        $sourceId = func_get_arg(0);
        $source = $this->getSourceById($sourceId)->toArray();

        // override source with options if any 
        $source = array_merge($source, $options);

        if(empty($source['items_type_id'])) {
            throw new ApplicationException('You must specifiy the type of items');
        }
        if(empty($source['items_parent_id']) || !$itemsParent = ItemBaseModel::find($source['items_parent_id'])) {
            throw new ApplicationException('You must specifiy a parent for items');
        }
        
        $childSourceId = null;
        if(!empty($source['child_list_crawler_id']) && $this->getSourceById($source['child_list_crawler_id'])) {
            $childSourceId = $source['child_list_crawler_id'];
        }

        

        $listUrl = $this->vars['listUrl'] = $source['list_url'];
        $listCrawlPattern = $this->vars['listParsePattern'] = $source['list_crawl_pattern'];
        $pageParameter = $this->vars['pageParameter'] = $source['page_parameter'];
        $startPageID = $this->vars['startPageID'] = $source['start_page_id'] ? $source['start_page_id'] : null;
        $endPageID = $this->vars['endPageID'] = $source['end_page_id'] ? $source['end_page_id'] : null;
        
        $articlesList = $this->crawlArticlesList($listUrl, $listCrawlPattern, $pageParameter, $startPageID, $endPageID, post('Source[params]'));

        if($output) {
            $output->writeln("\r\n" . 'Starting crawl for articles at ' . $listUrl . "\r\n");
            $progressBar = $output->createProgressBar(count($articlesList));
        }

        if(isset($options['_start_from']) && $options['_start_from'] > 0) {
            $articlesList = array_slice($articlesList, $options['_start_from'] - 1);
        }

        foreach($articlesList as $articleInfo) {

            $articleData = [];

            // load the corresponding item from db, if it exists 
            $item = ItemBaseModel::where('url', $articleInfo['url'])->first();

            // if we don't have the item already or want to refresh 
            // parse the article again 
            if(!$item || $forceRefresh) {
                $articleData = $this->parseArticle($articleInfo['url'], $source['params'], true);
            }

            $articleData['type'] = $source['items_type_id'];
            $articleData['parent_id'] = $source['items_parent_id'];
            if(!empty($itemsParent['publisher_id'])) {
                $articleData['publisher_id'] = $itemsParent['publisher_id'];
            }
            $articleData['parent_id'] = $source['items_parent_id'];

            // consider this published, since we get it online
            $articleData['status'] = 1; 
            $articleData['html_crawler_id'] = $source['id']; 

            // allow passing params to child items 
            // eg. pass the publisher ID from parent to children 
            if(isset($options['item_params'])) {
                $articleData = array_merge($articleData, $options['item_params']);
            }

            // fix potential multi-part abstract or table of contents
            if(isset($articleData['abstract']) && is_array($articleData['abstract'])) {
                $articleData['abstract'] = implode("\r\n", $articleData['abstract']);
            }
            if(isset($articleData['table_of_contents']) && is_array($articleData['table_of_contents'])) {
                $articleData['table_of_contents'] = implode("\r\n", $articleData['table_of_contents']);
            }

            if(!$item || $forceRefresh) {
                $item = ItemBaseModel::createItem($articleData, 'import'); 
            }

            if($output) {
                //$output->writeln("\r\n" . 'Crawled HTML at ' . $articleInfo['url'] . "\r\n");
                $progressBar->advance(1);
            }

            if($item && $item->url && !empty($childSourceId)) {
                $options = [
                    'list_url' => $item->url,
                    'items_parent_id' => $item->id,
                    'item_params' => [
                        'publisher_id' => $item->publisher_id,
                        'online_publication_date' => $item->online_publication_date,
                        'year' => $item->year,
                    ],
                ];
                $this->onImportItems($childSourceId, $options, $forceRefresh, $output);
            }

            // stop after 1st item imported 
            //return false;
        }

        if($output) {
            $output->writeln("\r\n" . 'Finished crawl for articles at ' . $listUrl . "\r\n");
        }
        
    }
    
    /**
     * Preview article extracted fields based on the Item Parser patterns
     */
    public function onPreviewArticle() 
    {
        $URL = urldecode(post('URL'));
        $params = post('Source[params]');

        if(empty($params) && $childListCrawlerId = post('childListCrawlerId')) {
            if($childListCrawler = SourceModel::find($childListCrawlerId)) {
                $params = $childListCrawler->params;
            }
        }

        $articleData = $this->parseArticle($URL, $params);

        // convert back authors data to simple strings 
        if(isset($articleData['authors']) && !empty($articleData['authors'])) {

            foreach($articleData['authors'] as $k => $v) {
                $articleData['authors'][$k] = $v['first_name'] . ' ' . $v['last_name'];
            }
        }

        $content = self::makePartial('parsed_article', compact('URL', 'articleData'));

        return $content;
    }

    public function onParseArticleSave() 
    {
        // temp override of the save functionality
        
        $URL = urldecode(post('URL'));         
        $params = post('Source[params]');

        Flash::success('Item saved');

        return true;

        $data = $this->parseArticle($URL, $params); 
        ItemBaseModel::createItem($data, 'import');
        
        $article = new ArticleModel(); 
        $data = post(); 
        foreach($data as $k => $v) {
            $data[$k] = strip_tags(urldecode($v), '<a>,<i>,<strong>,<b>');
        }
        $article->fill($data);
        $article->save();
        
    }
    
    /**
     * If a children crawler was selected, crawl and parse the children of the current url
     */
    public function onPreviewChildren() 
    {
        $URL = $listUrl = urldecode(post('URL'));  
        $childListCrawlerId = post('Source[child_list_crawler_id]');
        $parentTitle = trim(post('parentTitle'));
        $parentUrl = trim(post('parentUrl'));

        if(!$childListCrawler = $this->getSourceById($childListCrawlerId)) {
            throw new ApplicationException('The selected child list crawler doesn\'t exist!');
        }

        $listParsePattern = $childListCrawler->list_crawl_pattern;
        
        $processedArticles = $this->crawlArticlesList($listUrl, $listParsePattern, $childListCrawler->page_parameter, $childListCrawler->start_page_id, $childListCrawler->end_page_id, false, $childListCrawler->params);

        return self::makePartial('children-preview', compact('listUrl', 'listParsePattern', 'processedArticles', 'childListCrawlerId', 'parentTitle', 'parentUrl'));
        
    }

    public function crawlArticlesList($listUrl, $listCrawlPattern, $pageParameter = null, $startPageID = null, $endPageID = null, $params = []) 
    {
        $processedArticles = [];
        
        if($pageParameter && $startPageID) {
            
            if(!$endPageID || $endPageID < $startPageID) {
                $endPageID = $startPageID;
            }
            
            for($pageID = $startPageID; $pageID <= $endPageID; $pageID++) {
                $processedArticles = array_merge($processedArticles, $this->parseArticlesList($listUrl, $listCrawlPattern, $pageParameter, $pageID, $params));
            }
        }
        else {
            $processedArticles = array_merge($processedArticles, $this->parseArticlesList($listUrl, $listCrawlPattern, null, null, $params));
        }

        return $processedArticles;
    }
    
    protected function parseArticlesList($listUrl, $listCrawlPattern, $pageParameter = null, $pageID = null, $params = []) 
    {

        $listUrlParts = parse_url($listUrl); 
        $baseListUrl = $listUrlParts['scheme'] . '://' . $listUrlParts['host'];
        
        $listUrl = $listUrlParts['scheme'] . '://' . $listUrlParts['host'] . $listUrlParts['path'];
        
        if(isset($listUrlParts['query'])) {
            $queryParts = [];
            $query = $listUrlParts['query']; 

            if(!empty($query)) {
                parse_str($query, $queryParts);
            }

            if(!empty($pageParameter) && $pageID > 0) {
                $queryParts[$pageParameter] = $pageID;
            }

            $listUrlParts['query'] = http_build_query($queryParts);
            
            $listUrl .= '?' . $listUrlParts['query'];
        }

        $articles = [];
        $processedArticles = [];

        if(filter_var($listUrl, FILTER_VALIDATE_URL)) {
            
            $processedArticles = [];

            $crawlData = CommonCrawler::crawlUrls([$listUrl]);

            if(empty($crawlData['bodies'][0])) {
                throw new ApplicationException('The crawled HTML returned empty');
            }
            
            phpQuery::newDocumentHTML($crawlData['bodies'][0]);

            $articlesPage = pq($listCrawlPattern);
        
            foreach($articlesPage as $k => $article) {

                $article = pq($article);

                $href = $article->attr('href');
                // if this is a relative uri, we need to add the domain 
                if(stripos($href, 'http') === false) {
                    $href = $baseListUrl . '/' . ltrim($href, '/');
                }
                $article->attr('href', $href);

                // store an array of summary info to be displayed in the preview list 
                $articleSummary = [
                    'title' => $article->text(),
                    'url' => $href,
                ];
                
                $processedArticles[$k] = $articleSummary;
            }
            
        }
        
        return $processedArticles;
    }

    protected function parseArticle($URL, $params = []) 
    {
        
        $data = [
            'url' => $URL,
        ];
        
        $model = [
          'original_url' => $URL,  
        ];
        
        if(empty($params)) {
            return $data;
        }
                
        if(filter_var($URL, FILTER_VALIDATE_URL)) {

            $crawlData = CommonCrawler::crawlUrls([$URL]);

            if(empty($crawlData['bodies'][0])) {
                throw new ApplicationException('The crawled HTML returned empty for ' . $URL);
            }
            $pageHtml = $crawlData['bodies'][0];

            $enc = mb_detect_encoding($pageHtml);
            if($enc !== 'UTF-8') {
                $pageHtml = utf8_encode($pageHtml); 
            }

            phpQuery::newDocumentHTML($pageHtml);

            foreach($params as $paramArray) {
                $k = $paramArray['item_field'];
                $pattern = $paramArray['item_html_path'];

                foreach(pq($pattern) as $v) {
                    $data[$k][] = trim(pq($v)->html());
                }
                
                // store just the first value of multiple ISBN of the same type 
                if(in_array($k, ['isbn', 'eisbn']) && isset($data[$k]) && count($data[$k]) > 1) {
                    $data[$k] = array_slice($data[$k], 1);
                }
                if(isset($data[$k]) && count($data[$k]) == 1) {
                    $data[$k] = $data[$k][0];
                }

                if(isset($data[$k])) {

                    if(is_string($data[$k])) {
                        $data[$k] = HtmlCleaner::cleanHtmlAttribute($k, $data[$k], $URL);
                    }
                    elseif(is_array($data[$k])) {
                        $slices = [];
                        foreach($data[$k] as $kk => $vv) {
                            $slice = HtmlCleaner::cleanHtmlAttribute($k, $vv, $URL);
                            if(is_array($slice)) {
                                $slices = array_merge($slices, $slice);
                            }
                            else {
                                $slices[] = $slice;
                            }
                        }
                        $data[$k] = $slices;
                    }
                }
                
            }
                       
        }

        if(isset($data['online_publication_date']) && !empty($data['online_publication_date']) && (!isset($data['year']) || empty($data['year']))) {
            $data['year'] = substr($data['online_publication_date'], 0, 4);
        }
        
        return $data;
        
    }
}
