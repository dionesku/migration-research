<?php namespace Nextico\Crawler\Models;

use Config;
use Model;
use Elasticsearch\ClientBuilder;
use Elasticsearch\Common\Exceptions\Missing404Exception;

/**
 * Model
 */
class Article extends Model
{
    use \October\Rain\Database\Traits\Validation;
    
    //use \October\Rain\Database\Traits\SoftDelete;

    protected $dates = ['deleted_at'];

    /**
     * @var array Mass fillable fields
     */
    protected $fillable = [
        'title', 
        'abstract_text', 
        'doi_code', 
        'original_url',
        'source_id',
    ];
    /**
     * @var array Validation rules
     */
    public $rules = [
    ];
    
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

    /**
     * @var string The database table used by the model.
     */
    public $table = 'nextico_crawler_articles';
    
    public function __construct()
    {
        
        $this->esClient = ClientBuilder::create()->setHosts(Config::get('elasticsearch.db.hosts'))->build();
        
        parent::__construct();
    }
    
    public function beforeSave() {
        if(empty($this->source_id)) {
            $this->source_id = 0;
        }
    }
    
    public function afterSave() {
        // update the article in the elasticsearch db 
        $esResponse = $this->updateArticleInES(); 
    }
    
    
    public function beforeDelete() {
        
        // delete the article from the elasticsearch db 
        return $this->deleteArticleFromES();  
    }
    
    public function prepareArticleForES($article = null, $includeBody = true) {
        
        $data = [];
        if(empty($article)) {
            $article = $this->toArray();
        }
        elseif(!is_array($article)) {
            $article = $article->toArray();
        }
        if(!empty($article)) {
            $data['id'] = $article['id'];
            $data['index'] = 'articles';
            $data['type'] = 'article';
            if($includeBody) {
                $data['body'] = $article;
            }
            
        }
        return $data;
    }
    
    public function createArticleInES($article = null) {
        
        $data = $this->prepareArticleForES($article);
        if(!empty($data)) {
            return $this->esClient->create($data);
        }
        
    }
    
    public function updateArticleInES($article = null) {
        
        $data = $this->prepareArticleForES($article);
        
        if(!empty($data)) {
            
            $params = array_intersect_key($data, array_flip(['id', 'index', 'type']));
            
            try {
                $esArticle = $this->esClient->get($params); 
                
                $data['body'] = [
                    'doc' => $data['body'],
                ];
                return $this->esClient->update($data);
                
            } catch (Missing404Exception $ex) {
                return $this->createArticleInES($article);
            }

        }
        
    }
    
    public function deleteArticleFromES($article = null) {
        
        $data = $this->prepareArticleForES($article, false);
        if(!empty($data)) {
            return $this->esClient->delete($data);
        }
        
    }
}
