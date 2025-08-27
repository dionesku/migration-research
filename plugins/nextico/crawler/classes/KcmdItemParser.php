<?php namespace Nextico\Crawler\Classes;

use Config;
use Nextico\Crawler\Classes\BaseParser;
use October\Rain\Exception\ApplicationException;

class KcmdItemParser extends BaseParser {
    
    public $apiId = 3;
    
    public $config = [

        'mappings'      => [
            'data_id'           => 'id',
            'title'             => 'title', 
            'extras'            => 'extras', // most of the data is here; we process in the postParseCallback
            'abstract'          => 'notes', 
            'funding_organisation_name'    => 'organization > title',
            'resources'         => 'resources',
            'tags'              => 'tags',
            'groups'            => 'groups',
            

        ],
        
        'postParseCallback'     => 'parseItemData',

    ];
    
    
    public function __construct($config = []) {
        
        $config = array_merge_recursive($this->config, $config);   
        parent::__construct($this->apiId, $config);
        
    }   
    
    public function parseItemData($data = []) {
        
        $extras = $data['extras'];
        $extrasData = [];
        foreach($extras as $v) {
            $extrasData[$v['key']] = $v['value'];
        }
        
        $package_type = array_get($extrasData, 'package_type');
        
        switch($package_type) {
            
            case 'project': 
                $data['type'] = 9;
                break;
            
            case 'dataset': 
                $data['type'] = 10;
                break;
            
            default: 
                $data['type'] = 10;
            
        }
        
        // project
        if($data['type'] == 9) {
            $data['project_id'] = $data['data_id'];
            $data['project_acronym'] = array_get($extrasData, 'shortName');
            $data['funding_organisation_funding_scheme'] = array_get($extrasData, 'funding_scheme');
            
            $data['year'] = $this->getYearFromString(array_get($extrasData, 'start_date', ''));
            $data['end_year'] = $this->getYearFromString(array_get($extrasData, 'end_date', ''));
            
        }
        elseif($data['type'] == 10) {
            $data['dataset_id'] = $data['data_id'];
            
            $data['year'] = $this->getYearFromString(array_get($extrasData, 'temporal_start', ''));
            $data['end_year'] = $this->getYearFromString(array_get($extrasData, 'temporal_end', ''));
            
            
            $frequency = array_get($extrasData, 'frequency', '');
            switch($frequency) {
                
                case 'annual': 
                    $data['frequency'] = '2';
                    break;
                
                case 'month': 
                    $data['frequency'] = '1';
                    break;

                default: 
                    $data['frequency'] = 4;
            }
            // multi year
            if(strpos($frequency, 'years') !== false) {
                $data['frequency'] = 3;
            }

        }
        
        // get the url from the first resource that has the same id as the dataset/project
        if(!empty($data['resources'])) {
            foreach($data['resources'] as $v) {
                if(($v['id'] == $data['data_id'] || $v['package_id'] == $data['data_id']) && is_string($v['url'])) {
                    $data['url'] = $v['url'];
                    break;
                }
            }
        }
        
        // keywords 
        $keywords = [];
        foreach($data['tags'] as $tag) {
            $keywords[] = strtolower(str_replace('_', ' ', $tag['display_name']));
        }
        foreach($data['groups'] as $group) {
            $keywords[] = strtolower(str_replace('_', ' ', $group['display_name']));
        }
        $data['keywords'] = implode(',', $keywords);
        unset($data['tags']); 
        unset($data['groups']); 

        $publishers = $package_type = array_get($extrasData, 'multiple_publishers');
        if(!empty($publishers)) {
            $publishers = json_decode($publishers, true);
            if(isset($publishers[0]['name'])) {
                $data['publisher_name'] = $publishers[0]['name'];
            }
        }
        
        // set pseudo author
        $author = [
            'type' => 2,
            'entity_role' => 2,
        ];
        if(isset($data['publisher_name'])) {
            $author['organisation_name'] = $data['publisher_name'];            
        }
        else {
            $author['organisation_name'] = $data['funding_organisation_name'];
        }
        $data['authors'][] = $author;

        unset($data['extras']);
        unset($data['resources']);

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

