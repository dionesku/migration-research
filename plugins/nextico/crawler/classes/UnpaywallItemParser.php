<?php namespace Nextico\Crawler\Classes;

use Config;
use Nextico\Crawler\Classes\BaseParser;
use October\Rain\Exception\ApplicationException;

class UnpaywallItemParser extends BaseParser {
    
    public $apiId = 2;
    
    public $config = [

        'mappings'      => [
            
            'type'              => [
                'path'          => 'genre', 
                'callback'      => 'parseUnpaywallType',
            ],
            
            'title'             => 'title', 
            'parent_data_title' => 'journal_name', 
            'parent_data_access_type' => [
                'path'          => 'journal_is_oa', 
                'callback'      => 'processAccessType'
            ], 
            'parent_data_issn' => [
                'path'          => 'journal_issns',
                'callback'      => 'processIssns'
            ], 
            
            'publisher_name'    => 'publisher', 
            'doi'               => 'doi', 
            
            'issn'              => [
                'path'          => 'journal_issns',
                'callback'      => 'processIssns'
            ],

            'page_numbers'      => 'prism:pageRange', 
            'year'              => 'year',
            
            'online_publication_date' => 'published_date',

            'access_type'       => [
                'path'          => 'is_oa', 
                'callback'      => 'processAccessType'
            ],
            
            'authors'           => [
                'path'          => 'z_authors', 
                'callback'      => 'processAuthorsArray',
            ]


        ],
        
        'postParseCallback'     => 'parseItemData',

    ];
    
    
    public function __construct($config = []) {
        
        $config = array_merge_recursive($this->config, $config);   
        parent::__construct($this->apiId, $config);
        
    }   
    
    public function parseUnpaywallType($element) {
        
        switch($element) {
            
            case 'book': 
                return 3; // book chapter
                break;
            
            case 'book-chapter': 
                return 4; // book chapter
                break;
            
            default: 
                return 2; // journal article 

        }
        
        
    }
   
    public function processIssns($element) {
        
        if(!empty($element)) {
            $parts = explode(',', $element);
            $element = str_replace('-', '', $parts[0]);
        }
        return $element;
    }
    /**
     * Extract the Year from the coverDate param we get from the API
     * @param string $element
     * @return string
     */
    public function processAccessType($element) {
        return $element == false ? 2 : 1;
    }
    
    public function processAuthorsArray($element) {
        
        $data = [];
        $x = 1;
        if(is_array($element)) {
            foreach($element as $k => $v) {
                $data[$k]['first_name'] = $v['given'];
                $data[$k]['last_name'] = $v['family'];
                $data[$k]['entity_role'] = $x == 1 ? 1 : 2;
                $x++;
            }
        }

        return $data;
    }
    
    public function parseItemData($data = []) {
        
        return [
            'items' => [
                $data,
            ],
        ];
        
    }

}

