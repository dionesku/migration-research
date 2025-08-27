<?php namespace Nextico\Crawler\Classes;

use Illuminate\Support\Carbon;
use October\Rain\Database\Collection;
use Config;
use Nextico\Crawler\Classes\BaseParser;
use October\Rain\Exception\ApplicationException;

class CrossrefItemParser extends BaseParser {
    
    public $apiId = 4;
    
    public $config = [

        'mappings'      => [
            'title'             => 'title > 0', 
            'parent_data_title' => [
                'path'          => 'container-title', 
                'callback'      => 'getParentTitle',
            ], 
            'publisher_name'    => 'publisher', 
            'abstract'          => 'abstract',
            
            'issn'              => [
                'path'          => 'issn-type', 
                'callback'      => 'getIssn',
            ],
            
            'eissn'              => [
                'path'          => 'issn-type', 
                'callback'      => 'getEissn',
            ],
            
            'isbn'              => [
                'path'          => 'isbn-type', 
                'callback'      => 'getIsbn',
            ],
            
            'eisbn'              => [
                'path'          => 'isbn-type', 
                'callback'      => 'geteIsbn',
            ],
            
            'parent_data_issn'  => [
                'path'          => 'issn-type', 
                'callback'      => 'getIssn',
            ],
            
            'parent_data_eissn' => [
                'path'          => 'issn-type', 
                'callback'      => 'getEissn',
            ],
            
            'parent_data_isbn'  => [
                'path'          => 'isbn-type', 
                'callback'      => 'getIsbn',
            ],
            
            'parent_data_eisbn' => [
                'path'          => 'isbn-type', 
                'callback'      => 'geteIsbn',
            ],
            
            'lccn'              => [
                'path'          => 'LCCN', 
                'callback'      => 'getCode',
            ],
            
            'oclc'              => [
                'path'          => 'OCLC', 
                'callback'      => 'getCode',
            ],
            
            'doi'              => 'DOI',
            
            'volume'            => 'volume',
            'page_numbers'      => 'page', 
            'issue'             => 'issue', 
            'edition'           => 'edition-number',
            
            'authors'           => [
                'path'          => 'author',
                'callback'      => 'processAuthorsArray'
            ],
            'language'          => 'language', 
            
            'URL'               => 'URL', 

            'year'              => 'published > date-parts > 0 > 0',
            
            'online_publication_date' => [
                'path'          => 'published-online > date-parts > 0', 
                'callback'      => 'parseDateField',
            ],
            
            
            'type'              => [
                'path'          => 'type', 
                'callback'      => 'parseCrossrefType',
            ],

            
            'start_page'        => [
                'path'          => 'page', 
                'callback'      => 'parseStartPage',
            ],
            'end_page'          => [
                'path'          => 'page', 
                'callback'      => 'parseEndPage',
            ],


        ],
        
        'postParseCallback'     => 'parseItemData',

    ];
    
    
    public function __construct($config = []) {
        
        $config = array_merge_recursive($this->config, $config);   
        parent::__construct($this->apiId, $config);
        
    }   
    
    public function getParentTitle($element) {
        if(is_array($element) && !empty($element)) {
            return last($element);
        }
        return '';
    }
    
    public function getIssn($element) {
        if(is_array($element) && !empty($element)) {
            
            $item = (new Collection($element))->where('type', 'print')->first();
            if(!empty($item)) {
                return $item['value'];
            }
        }
        return '';
    }
    
    public function getEissn($element) {
        if(is_array($element) && !empty($element)) {
            
            $item = (new Collection($element))->where('type', 'electronic')->first();
            if(!empty($item)) {
                return $item['value'];
            }
        }
        return '';
    }
    
    public function getIsbn($element) {
        if(is_array($element) && !empty($element)) {
            
            $item = (new Collection($element))->where('type', 'print')->first();
            if(!empty($item)) {
                return $item['value'];
            }
        }
        return '';
    }
    
    public function getEisbn($element) {
        if(is_array($element) && !empty($element)) {
            
            $item = (new Collection($element))->where('type', 'electronic')->first();
            if(!empty($item)) {
                return $item['value'];
            }
        }
        return '';
    }
    
    public function getCode($element) {
        if(is_array($element) && isset($element[0])) {
            return $element[0];
        }
        return '';
    }
    
    public function parseDateField($element) {
        
        if(isset($element) && is_array($element) && count($element) == 3) {
            $dt = new Carbon(implode('-', $element));
            return $dt->format('Y-m-d'); 
        }
        return '';
        
    }
    
    public function parseStartPage($element) {

        if(strpos($element, '-') !== false) {
            $parts = explode('-', $element);
            $page = $parts[0];
        }
        else {
            $page = $element;
        }
        return is_numeric($page) ? $page : '';
    }
    
    public function parseEndPage($element) {
        
        if(strpos($element, '-') !== false) {
            $parts = explode('-', $element);
            $page = $parts[1];
        }
        else {
            $page = $element;
        }
        return is_numeric($page) ? $page : '';
    }
    
    public function parseCrossrefType($element) {
        
        $type = 2;
        
        switch($element) {
            
            case 'edited-book': 
            case 'book-series': 
            case 'reference-book': 
            case 'book-set': 
            case 'book': 
                $type = 3;                
                break;
            
            case 'book-section': 
            case 'book-track': 
            case 'book-part': 
            case 'book-chapter': 
                $type = 4;
                break;
            
            case 'journal-volume': 
            case 'journal-issue': 
            case 'journal': 
                $type = 1;
                break;
            
            case 'journal-article': 
                $type = 2;
                break;
            
            case 'report-series': 
                $type = 7;
                break;
            
            case 'report': 
                $type = 8;
                break;
            
            case 'project': 
                $type = 9;
                break;
            
            case 'dataset': 
                $type = 10;
                break;
            
            default: 
                $type = 2;
            
        }
        return $type;
        
    }
    
    public function parseItemData($data = []) {

        // return an empty item if we don't have authors, to prevent the application error on item save 
        if(empty($data['authors'])) {
            //return [];
        }
        
        foreach($data as $k => $v) {
            if(is_string($v)) {
                $data[$k] = trim($v);
            }
        }
        
        
        if(empty($data['year']) && !empty($data['online_publication_date'])) {
            $data['year'] = $this->getYearFromString($data['online_publication_date']);
        }
        
        
        return $data;
        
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
                if(isset($element['family'])) {
                    $data['last_name'] = $element['family'];
                }
                if(isset($element['given'])) {
                    $data['first_name'] = $element['given'];
                }            
            }
        }
        if(!empty($data)) {
            if(isset($element['sequence']) && $element['sequence'] == 'first') {
                $data['entity_role'] = 1;
                $data['pivot']['entity_role'] = 1;
            }
            else {
                $data['entity_role'] = 2;
                $data['pivot']['entity_role'] = 2;
            }
        }
        return $data;
    }
    
    public function getYearFromString($str) {
        
        $str = preg_replace('#[\D]+#', '', $str); 
        if(is_numeric($str)) {
            $str = substr($str, 0, 4);
        }
        else {
            $str = null;
        }
        return $str;
    }

}

