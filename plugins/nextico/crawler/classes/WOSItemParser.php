<?php
namespace Nextico\Crawler\Classes;

use Illuminate\Support\Carbon;
use October\Rain\Database\Collection;
use Config;
use Nextico\Crawler\Classes\BaseParser;
use October\Rain\Exception\ApplicationException;

class WOSItemParser extends BaseParser
{

    public $apiId = 6;

    public $wosId = null;

    public $config = [

        'mappings' => [
            'wos_id' => 'UID',
            'static_data' => 'static_data',
            'dynamic_data' => 'dynamic_data',
        ],

        'postParseCallback' => 'parseItemData',

    ];


    public function __construct($config = [])
    {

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

        if ($wosContentType) {
            if (isset($mappings[$wosContentType])) {
                return $mappings[$wosContentType];
            }
            return null;
        }

        return $mappings;
    }

    public function parseItemData($rawData = [])
    {
        // array of corresponding item data to match the placeholders  
        $itemData = [];
        $itemData['wos_id'] = $this->wosId = $rawData['wos_id'];

        $doctype = is_array($rawData['static_data']['summary']['doctypes']['doctype']) ? $rawData['static_data']['summary']['doctypes']['doctype'][0] : $rawData['static_data']['summary']['doctypes']['doctype'];

        $itemData['original_type'] = $doctype;
        $itemData['type'] = $this->getWosContentTypeMappings($doctype);

        // get the item title and parent title if available 
        $titles = array_get($rawData, 'static_data.summary.titles.title', []);
        foreach ($titles as $titleItem) {
            $titleType = (string) $titleItem['type'];
            $title = (string) $titleItem['content'];
            if ($titleType == 'source') {
                $itemData['parent_title'] = $title;
            } elseif ($titleType == 'item') {
                $itemData['title'] = $title;
            }
        }

        // get DOI, ISSN, EISSN etc. 
        if (isset($rawData['dynamic_data']['cluster_related']['identifiers']['identifier'])) {
            foreach ($rawData['dynamic_data']['cluster_related']['identifiers']['identifier'] as $d) {
                if (isset($d['type']) && isset($d['value'])) {
                    $itemData[$d['type']] = $d['value'];
                }
            }
        }


        // get the pub info 
        $pubinfo = array_get($rawData, 'static_data.summary.pub_info', []);

        $itemData['year'] = array_get($pubinfo, 'pubyear');
        $itemData['issue'] = array_get($pubinfo, 'issue');
        $itemData['volume'] = array_get($pubinfo, 'vol');
        $itemData['online_publication_date'] = array_get($pubinfo, 'sortdate') ? date('Y-m-d', strtotime(array_get($pubinfo, 'sortdate'))) : null;

        // get the start and end pages 
        $startPage = array_get($pubinfo, 'page.begin');
        $endPage = array_get($pubinfo, 'page.end');
        if ($startPage && $endPage) {
            $itemData['page_numbers'] = $startPage . '-' . $endPage;
        } else {
            $itemData['page_numbers'] = '';
        }

        // get the language info 
        $languages = array_flip(Config::get('nextico.structure::language_codes'));
        $languagesCount = array_get($rawData, 'static_data.fullrecord_metadata.languages.count', 1);
        // if there are multiple languages, get the primary language
        if ($languagesCount > 1) {
            $recordLanguages = array_get($rawData, 'static_data.fullrecord_metadata.languages.language', []);
            foreach ($recordLanguages as $language) {
                if ((string) $language['type'] == 'primary') {
                    $itemData['language'] = array_get($languages, (string) $language['content']);
                }
            }
        } else {
            $itemData['language'] = array_get($languages, array_get($rawData, 'static_data.fullrecord_metadata.languages.language.content'));
        }

        // get the publisher info 
        $itemData['publisher_name'] = array_get($rawData, 'static_data.summary.publishers.publisher.names.name.display_name');
        $fullAddress = array_get($rawData, 'static_data.summary.publishers.publisher.address_spec.full_address');
        $fullAddressArray = explode(',', $fullAddress);
        $publisherCountry = trim(array_pop($fullAddressArray));
        $itemData['publisher_country'] = $publisherCountry;
        $itemData['publisher_city'] = array_get($rawData, 'static_data.summary.publishers.publisher.address_spec.city');

        // get the authors info 
        $itemData['authors'] = [];
        $authorsCount = array_get($rawData, 'static_data.summary.names.count', 1);
        if ($authorsCount == 1) {
            $recordAuthors = [array_get($rawData, 'static_data.summary.names.name', [])];
        } else {
            $recordAuthors = array_get($rawData, 'static_data.summary.names.name', []);
        }
        $itemData['authors'] = $this->processAuthors($recordAuthors);

        // get the abstract
        $abstract = null;
        $hasAbstract = array_get($rawData, 'static_data.summary.pub_info.has_abstract') == 'Y';
        if ($hasAbstract) {
            $abstractPartsCount = array_get($rawData, 'static_data.fullrecord_metadata.abstracts.count', 1);
            if ($abstractPartsCount == 1) {
                $abstractParts = [array_get($rawData, 'static_data.fullrecord_metadata.abstracts.abstract', [])];
            } else {
                $abstractParts = array_get($rawData, 'static_data.fullrecord_metadata.abstracts.abstract', []);
            }

            $abstract = $this->processAbstract($abstractParts);
        }
        $itemData['abstract'] = $abstract;

        // get the keywords 
        $keywords = [];
        $keywordsCount = array_get($rawData, 'static_data.fullrecord_metadata.keywords.count', 1);


        if ($keywordsCount == 1) {
            $recordKeywords = [mb_strtolower(array_get($rawData, 'static_data.fullrecord_metadata.keywords.keyword', ''))];
        } else {
            $recordKeywords = array_get($rawData, 'static_data.fullrecord_metadata.keywords.keyword', []);
        }
        foreach ($recordKeywords as $keyword) {
            $keywords[] = mb_strtolower((string) $keyword);
        }
        $itemData['keywords'] = implode(',', $keywords);

        // get the citations count 
        $itemData['citations_count'] = collect(array_get($rawData, 'dynamic_data.citation_related.tc_list.silo_tc', []))->sum('local_count');
        $itemData['wos_citations_count'] = collect(array_get($rawData, 'dynamic_data.citation_related.tc_list.silo_tc', []))->where('coll_id', 'WOS')->sum('local_count');
        $itemData['raw_json'] = json_encode($rawData, JSON_PRETTY_PRINT);

        return $itemData;

    }

    public function processAuthors($recordAuthors = [])
    {
        $authors = [];
        foreach ($recordAuthors as $authorData) {
            if (array_get($authorData, 'role') == 'author' && array_get($authorData, 'first_name') && array_get($authorData, 'last_name')) {
                $authors[] = [
                    'type' => 1, // person in entities table 
                    'first_name' => array_get($authorData, 'first_name'),
                    'last_name' => array_get($authorData, 'last_name'),
                    'organisation_name' => null,
                    'entity_role' => intval($authorData['seq_no']) == 1 ? 1 : 2,
                    // we create a pseudo author identifier from the wos_id and fist and last name
                    'wos_entity_id' => $this->wosId . '_' . array_get($authorData, 'first_name') . '_' . array_get($authorData, 'last_name'),
                ];
            } elseif (array_get($authorData, 'role') == 'corp' && array_get($authorData, 'full_name')) {
                // some names have role != 'author', eg. 'corp' as in WOS:000538182800005 
                $authors[] = [
                    'type' => 2, // organization in entities table
                    'first_name' => null,
                    'last_name' => null,
                    'organisation_name' => array_get($authorData, 'full_name'),
                    'entity_role' => intval($authorData['seq_no']) == 1 ? 1 : 2,
                    // we create a pseudo author identifier from the wos_id and fist and last name
                    'wos_entity_id' => $this->wosId . '_' . array_get($authorData, 'full_name'),
                ];
            }
        }
        return $authors;
    }

    public function processAbstract($abstractParts = [])
    {
        $abstract = [];
        foreach ($abstractParts as $abstractPart) {
            $abstractParagraphs = array_get($abstractPart, 'abstract_text.p');
            if (is_array($abstractParagraphs)) {
                foreach ($abstractParagraphs as $abstractParagraph) {
                    $abstract[] = strip_tags($abstractParagraph);
                }
            } else {
                $abstract[] = strip_tags($abstractParagraphs);
            }
        }
        return implode("\r\n", $abstract);
    }


}

