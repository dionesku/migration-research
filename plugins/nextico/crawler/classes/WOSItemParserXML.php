<?php namespace Nextico\Crawler\Classes;

use Config;
use Nextico\Crawler\Classes\BaseParser;

class WOSItemParserXML extends BaseParser {
    
    public $apiId = 6;

    public $wosId = null;
    
    public $config = [

        'mappings'      => [
            'wos_id'             => 'UID', 
            'static_data' => 'static_data',
            'dynamic_data' => 'dynamic_data',
            'xml' => 'xml',
        ],
        
        'postParseCallback'     => 'parseItemData',

    ];
    
    
    public function __construct($config = []) {
        
        $config = array_merge_recursive($this->config, $config);   
        parent::__construct($this->apiId, $config);
        
    }   

    /**
     * Get the mappings between the WoS content types and CM content types 
     * If $wosContentType is supplied, return the corresponding CM type ID
     */
    public function getWosContentTypeMappings($wosContentType = '') 
    {
        $mappings = [
            'Article' => 2,
            'Bibliography' => 0,
            'Biographical-Item' => 0,
            'Book' => 3,
            'Book Chapter' => 4,
            'Book Review' => 2,
            'Chronology' => 0,
            'Correction' => 2,
            'Correction, Addition' => 2,
            'Discussion' => 2,
            'Editorial Material' => 2,
            'Film Review' => 0,
            'Item About an Individual' => 2,
            'Letter' => 0,
            'Meeting Abstract' => 0,
            'News Item' => 0,
            'Note' => 2,
            'Reprint' => 2,
            'Retraction' => 0,
            'Review' => 2,
            'Software Review' => 0,
            'TV Review, Radio Review' => 0,
        ];

        if($wosContentType) {
            if(isset($mappings[$wosContentType])) {
                return $mappings[$wosContentType];
            }
            return null;
        }

        return $mappings;
    }
    
    public function parseItemData($rawData = []) 
    {
        $xmlString = array_get($rawData, 'xml', $rawData);


        $xml = simplexml_load_string($xmlString);
        $json = json_encode($xml);
        $rawData = json_decode($json, true);

        // array of corresponding item data to match the placeholders  
        $itemData = [];

        $itemData['wos_id'] = $this->wosId = $rawData['UID'];

        $doctype = is_array($rawData['static_data']['summary']['doctypes']['doctype']) ? $rawData['static_data']['summary']['doctypes']['doctype'][0] : $rawData['static_data']['summary']['doctypes']['doctype'];

        $itemData['original_type'] = $doctype;
        $itemData['type'] = $this->getWosContentTypeMappings($doctype);

        // get the item title and parent title if available 
        $titles = $xml->static_data->summary->titles->title;
        foreach($titles as $title) {
            $titleType = (string)$title['type'];
            if($titleType == 'source') {
                $itemData['parent_data_title'] = (string)$title;
            }
            elseif($titleType == 'item') {
                $itemData['title'] = (string)$title;
            }
        }
        
        // get DOI, ISSN, EISSN etc. 
        if(isset($rawData['dynamic_data']['cluster_related']['identifiers']['identifier'])) {
            foreach($rawData['dynamic_data']['cluster_related']['identifiers']['identifier'] as $d) {
                if(!isset($d['@attributes'])) {
                    if(isset($d['type']) && isset($d['value'])) {
                        $itemData[$d['type']] = $d['value'];
                    }
                }
                else {
                    $itemData[$d['@attributes']['type']] = $d['@attributes']['value'];
                }
                
            }
        }

        // get the pub info 
        $pubinfo = ((array)$xml->static_data->summary->pub_info->attributes())['@attributes'];
        $itemData['year'] = array_get($pubinfo, 'pubyear');
        $itemData['issue'] = array_get($pubinfo, 'issue');
        $itemData['volume'] = array_get($pubinfo, 'vol');
        $itemData['online_publication_date'] = array_get($pubinfo, 'sortdate') ? date('Y-m-d', strtotime(array_get($pubinfo, 'sortdate'))) : null;

        // get the start and end pages 
        $startPage = (string)$xml->static_data->summary->pub_info->page['begin'];
        $endPage = (string)$xml->static_data->summary->pub_info->page['end'];
        if($startPage && $endPage) {
            $itemData['page_numbers'] = $startPage . '-' . $endPage;
        }

        // get the language info 
        $languages = array_flip(Config::get('nextico.structure::language_codes'));
        foreach($xml->static_data->fullrecord_metadata->languages->language as $language) {
            if((string)$language['type'] == 'primary') {
                $itemData['language'] = array_get($languages, (string)$language);
            }
        }

        // get the publisher info 
        $itemData['publisher_name'] = (string)$xml->static_data->summary->publishers->publisher->names->name->display_name;
        $fullAddress = (string)$xml->static_data->summary->publishers->publisher->address_spec->full_address;
        $fullAddressArray = explode(',', $fullAddress);
        $publisherCountry = trim(array_pop($fullAddressArray));
        $itemData['publisher_country'] = $publisherCountry;
        $itemData['publisher_city'] = (string)$xml->static_data->summary->publishers->publisher->address_spec->city;

        // get the authors info 
        $itemData['authors'] = [];

        // dd((int)$xml->static_data->summary->names['count']);
        foreach($xml->static_data->summary->names->name as $authorData) {
            if((string)$authorData['role'] == 'author') {
                $itemData['authors'][] = [
                    'type' => 1, // person in entities table
                    'first_name' => (string)$authorData->first_name,
                    'last_name' => (string)$authorData->last_name,
                    'organisation_name' => null,
                    'entity_role' => intval($authorData['seq_no']) == 1 ? 1 : 2,
                    // we create a pseudo author identifier from the wos_id and fist and last name
                    'wos_entity_id' => $itemData['wos_id'] . '_' . (string)$authorData->first_name . '_' . (string)$authorData->last_name,
                ];
            } elseif((string)$authorData['role'] == 'corp') {
                // some names have role != 'author', eg. 'corp' as in WOS:000538182800005 
                $itemData['authors'][] = [
                    'type' => 2, // organization in entities table
                    'first_name' => null,
                    'last_name' => null,
                    'organisation_name' => (string)$authorData->full_name,
                    'entity_role' => intval($authorData['seq_no']) == 1 ? 1 : 2,
                    // we create a pseudo author identifier from the wos_id and fist and last name
                    'wos_entity_id' => $itemData['wos_id'] . '_' . (string)$authorData->full_name,
                ];
            }
            
        }

        // get the abstract
        $abstract = [];
        if((string)$xml->static_data->summary->pub_info['has_abstract'] == 'Y') {
            foreach($xml->static_data->fullrecord_metadata->abstracts->abstract->abstract_text->children() as $child) {
                $abstract[] = strip_tags($child->asXML());
            }
        }
        $abstract = implode("\r\n", $abstract);
        $itemData['abstract'] = $abstract;

        // get the keywords 
        $keywords = [];
        if(isset($xml->static_data->fullrecord_metadata->keywords)) {
            foreach($xml->static_data->fullrecord_metadata->keywords->children() as $keyword) {
                $keywords[] = mb_strtolower((string)$keyword);
            }
        }
        
        $itemData['keywords'] = implode(',', $keywords);

        // get the citations count 
        $itemData['citations_count'] = intval($xml->dynamic_data->citation_related->tc_list->silo_tc['local_count']);
        // $itemData['raw_xml'] = $xml->asXml();
        
        return $itemData;
        
    }
    

}

