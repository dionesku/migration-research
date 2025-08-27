<?php namespace Nextico\Crawler\Classes;

use Config;
use Nextico\Crawler\Classes\BaseParser;
use October\Rain\Exception\ApplicationException;

class ScopusItemParser extends BaseParser {
    
    public $apiId = 1;
    
    public $config = [

        'mappings'      => [
            'title'             => 'dc:title', 
            'parent_data_title' => 'prism:publicationName', 
            
            // the unique identifier for the parent item 
            // could be issn, isbn etc.
            'parent_data_source_item_id' => 'source-id', 
            
            'publisher_name'    => 'dc:publisher', 
            
            'issn'              => 'prism:issn',
            'isbn'              => 'prism:isbn',
            'lccn'              => 'prism:lccn',
            'oclc'              => 'prism:oclc',
            'doi'               => 'prism:doi', 
            'volume'            => 'prism:volume',
            'issue'             => 'prism:issueIdentifier', 
            
            'edition'           => 'prism:edition',
            
            'abstract'          => 'prism:teaser',
            
            'author_full_name'  => [
                'path'          => 'dc:creator', 
                'callback'      => 'processAuthorName'
            ],
            'scopus_id'         => [
                'path'          => 'dc:identifier',
                'callback'      => 'processScopusId'
            ],
            'scopus_pii'         => 'pii',
            'page_numbers'      => 'prism:pageRange', 
            'year'              => [
                'path'          => 'prism:coverDate', 
                'callback'      => 'parseYearFromCoverDate',
            ],
            'online_publication_date' => [
                'path'          => 'prism:coverDate', 
                'callback'      => 'parseDateField',
            ],
            
            'type'              => [
                'path'          => 'subtype', 
                'callback'      => 'parseScopusType',
            ],
            'scopus_type'       => 'prism:aggregationType', 
            'scopus_subtype'    => 'subtypeDescription',
            'access_type'       => [
                'path'          => 'openaccess', 
                'callback'      => 'processAccessType'
            ],
            
            'start_page'        => 'prism:startingPage',
            'end_page'          => 'prism:endingPage',
            
            
            
            'authors'           => [
                'path'          => 'authors > author',
                'callback'      => 'processAuthorsArray'
            ],

        ],
        
        'postParseCallback'     => 'parseItemData',

    ];
    
    
    public function __construct($config = []) {
        
        $config = array_merge_recursive($this->config, $config);   
        parent::__construct($this->apiId, $config);
        
    }   
    
    /**
     * Process the scopus id param from the string that we get from the API
     * @param string $element
     * @return string
     */
    public function processScopusId($element) {
        return str_replace('SCOPUS_ID:', '', $element);
    }
    
    /**
     * Extract the Year from the coverDate param we get from the API
     * @param string $element
     * @return string
     */
    public function parseYearFromCoverDate($element) {
        
        $element = $this->parseDateField($element); 
        return substr($element, 0, 4);
    }
    
    /**
     * Deal with various types of content the scopus api returns for date
     * @param type $element
     */
    public function parseDateField($element) {
        
        if(is_array($element)) {
            if(isset($element[0]['$'])) {
                $element = $element[0]['$'];
            }
            else {
                $element = '';
            }
        }
        return $element;
        
    }
    
    /**
     * Extract the Year from the coverDate param we get from the API
     * @param string $element
     * @return string
     */
    public function processAccessType($element) {
        return $element == 0 ? 2 : 1;
    }
    
    public function processAuthorsArray($element) {
        
        if(is_array($element)) {
            $data = [];
            foreach($element as $k => $v) {
                $element[$k] = $this->processAuthorName($v);
            }
        }
        else {
            $element = $this->processAuthorName($element);
        }
        return $element;
    }
    
    public function processAuthorName($element) {
        
        $data = [];
        if(!empty($element)) {
            if(is_array($element)) {
                if(isset($element['surname'])) {
                    $data['last_name'] = $element['surname'];
                }
                if(isset($element['given-name'])) {
                    $data['first_name'] = $element['given-name'];
                }            
            }
            else {
                if(strpos($element, ', ') !== false) {
                    $parts = explode(', ', $element);
                    $data['last_name'] = $parts[1];
                    $data['first_name'] = $parts[0];
                }
                else {
                    $parts = explode(' ', $element);
                    $data['last_name'] = array_shift($parts);
                    $data['first_name'] = implode(' ', $parts);
                }
            }
        }

        return $data;
    }
    
    public function parseScopusType($element) {
        
        switch($element) {
            
            case 'ch': 
                return 4; // book chapter
                break;
            
            default: 
                return 2; // journal article 

        }
        
        
    }
    
    public function parseItemData($data = []) {
        
        // process authors 
        if(!empty($data['authors'])) {
            foreach($data['authors'] as $k => $v) {
                if(isset($data['author_full_name']) && $data['author_full_name'] == $v) {
                    $data['authors'][$k]['entity_role'] = 1; // first author
                    $data['author_full_name']['entity_role'] = 1;
                }
                else {
                    $data['authors'][$k]['entity_role'] = 2; // author
                }
            }
        }
        else {
            $data['author_full_name']['entity_role'] = 1;
            $data['authors'][] = $data['author_full_name'];
        }
        
        // process page numbers 
        if(empty($data['page_numbers']) && !empty($data['start_page']) && !empty($data['end_page'])) {
            $data['page_numbers'] = $data['start_page'] . '-' . $data['end_page'];
        }
        
        // process the parent id - use issn or isbn as Journal / Book identifiers, if the source_id is missing 
        if(empty($data['parent_data_source_item_id'])) {
            if(!empty($data['issn'])) {
                $data['parent_data_source_item_id'] = $data['issn'];
            }
            elseif(!empty($data['isbn'])) {
                $data['parent_data_source_item_id'] = $data['isbn'];
            }
        }     
        
        $data['parent_data_issn'] = $data['issn'];
        $data['parent_data_isbn'] = $data['isbn'];
        $data['parent_data_lccn'] = $data['lccn'];
        $data['parent_data_oclc'] = $data['oclc'];
        
        return $data;
        
    }

}

