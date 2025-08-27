<?php namespace Nextico\Structure\Classes;

use BackendAuth;
use Config;
use Illuminate\Support\Facades\Request;
use Nextico\Structure\Models\LayerOneSettings;
use October\Rain\Exception\ApplicationException;

class Utils 
{
    public static function getRequestIP() 
    {
        return Request::ip();   
    }
    /**
     * Use this helper method to return encrypted request IP 
     * TODO: do the actual encryption 
     * @return type
     */
    public static function getEncryptedRequestIP() 
    {
        $ip = self::getRequestIP();
        // TODO: encrypt $ip 
        
        return $ip;   
    }

    public static function mergeItemArrays($arrays = []) {
        
        $data = [];
        
        foreach($arrays as $k => $v) {
            
            foreach($v as $kk => $vv) {

                if($kk == 'meta_data' && !is_array($vv) && !empty($vv)) {
                    $vv = json_decode($vv, true);
                }

                if(!is_array($vv) && !empty($vv)) {
                    $data[$kk] = $vv;
                }
                if(is_array($vv)) {
                    foreach($vv as $kkk => $vvv) {
                        if(!empty($vvv)) {
                            $data[$kk][$kkk] = $vvv;
                        }
                    }
                }
            }
        }
        return $data;
        
    }
    
    /**
     * Get layer 1 filter keywords as 2 arrays: keywords and phrases  
     * 
     * @return array 
     */
    public static function getLayer1Keywords() {
        
        $layer1ConfigKeywords = Config::get('nextico.structure::taxonomy_layer_1_keywords');     
        $aggsWildcards = [];
        $aggsPhrasePrefixes = [];
        
        foreach($layer1ConfigKeywords as $k => $v) {
            $v = trim($v);
            
            if(strpos($v, ' ') !== false) {
                $aggsPhrasePrefixes[] = $v;
            }
            else {
                $aggsWildcards[] = $v;
            }
        }
        
        if(!empty($aggsWildcards)) {
            sort($aggsWildcards);
        }
        if(!empty($aggsPhrasePrefixes)) {
            sort($aggsPhrasePrefixes); 
        }        
        
        return compact('aggsWildcards', 'aggsPhrasePrefixes');
    }
    
    public static function getLayer1MatchFields() 
    {
        return Config::get('nextico.structure::layer_1_match_fields');
    }

    public static function generateLayer1FiltersAdvanced() 
    {
        $layer1AdvancedQuery = LayerOneSettings::get('layer_one_advanced_search', '');
        if(empty($layer1AdvancedQuery)) {
            throw new ApplicationException('Layer 1 Advanced Query is empty!');
        }
        return $layer1AdvancedQuery;
    }

    public static function generateLayer1Filters() 
    {
        $layer1Keywords = self::getLayer1Keywords();
        
        $aggsWildcards = $layer1Keywords['aggsWildcards'];
        $aggsPhrasePrefixes = $layer1Keywords['aggsPhrasePrefixes'];     
        
        $filters = [];
        
        foreach($aggsWildcards as $aggWildcard) {
            
            $filters[] = [
                'wildcard' => [
                    'title' => $aggWildcard,
                ]
            ];
            $filters[] = [
                'wildcard' => [
                    'abstract' => $aggWildcard,
                ]
            ];
            $filters[] = [
                'wildcard' => [
                    'extracted_abstract' => $aggWildcard,
                ]
            ];

        }
        
        foreach($aggsPhrasePrefixes as $matchPhraseKeyword) {
            
            $filters[] = [
                "match_phrase_prefix" => [
                    "title" => $matchPhraseKeyword
                ]
            ];
            $filters[] = [
                "match_phrase_prefix" => [
                    "abstract" => $matchPhraseKeyword
                ]
            ];
            $filters[] = [
                "match_phrase_prefix" => [
                    "extracted_abstract" => $matchPhraseKeyword
                ]
            ];

        }

        return $filters;
    }

    public static function pp() 
    {
        $args = func_get_args();

        foreach($args as $data) {
            print '<pre>' . json_encode($data, JSON_PRETTY_PRINT) . '</pre>';  
        }
    }

    public static function dd() 
    {
        $args = func_get_args();
        self::pp($args);
        exit(); 
    }

    public static function debug($data, $exit = false) 
    {
        if(get('debug') !== null) {
            $backendUser = BackendAuth::getUser();
            if($backendUser->canDebug()) {
                //dump($data);
                self::pp($data);
                if($exit) {
                    exit();
                }
            }
        }
    }

    /**
     * Sort the array of authors of an item 
     * so that First Author is always first. 
     */
    public static function sortItemAuthors($authors = []) 
    {
        if(!empty($authors)) {
            $authors = collect($authors);
            $firstAuthorIndex = $authors->search(function ($item, $key) {
                if(isset($item['pivot_entity_role']) && $item['pivot_entity_role'] == 1 || isset($item['pivot']['entity_role']) && $item['pivot']['entity_role'] == 1) {
                    return $key;
                }
            });
            if($firstAuthorIndex !== false) {
                $firstAuthor = $authors->pull($firstAuthorIndex);
                $authors->prepend($firstAuthor);
            }
            $authors = $authors->toArray();
        }
        return $authors;
    }

    public static function cleanQueryString($query) 
    {
        // clean the query 
        mb_regex_encoding("UTF-8");
        //regex could also be \W
        $query = mb_ereg_replace('[^\w]', ' ', $query);
        $query = mb_ereg_replace('\s+', ' ', $query);

        return $query;
    }
}