<?php
namespace Nextico\Crawler\Classes;

use Illuminate\Support\Carbon;
use October\Rain\Database\Collection;
use Config;
use Nextico\Crawler\Classes\BaseParser;
use October\Rain\Exception\ApplicationException;

class IomLibraryItemParser extends BaseParser
{

    public $apiId = 9;

    public $config = [
        'mappings' => [
            'xml' => 'xmlRecord',
        ],
        'postParseCallback' => 'parseItemData',
    ];

    public $languages = [];

    // Don't forget to update file plugins/nextico/crawler/classes/IomLibraryListParser.php too
    public $typesMap = [
        '' => 3, // Book
        'Electronic copy only'          => 3, // Book
        'Softcover and Electronic copy' => 3, // Book

        // 'Electronic copy only' => 2, // Journal article
        // 'Contribution to book' => 4, // Book chapter
        // 'Working Paper'        => 6, // Working Paper
        // 'Technical Report'     => 8, // Report
        // 'Data Set'             => 10, // Data set
        // 'Thesis'               => 13, // Doctoral dissertation
    ];

    public function __construct($config = [])
    {
        $config = array_merge_recursive($this->config, $config);
        parent::__construct($this->apiId, $config);

        $this->languages = array_flip(Config::get('nextico.structure::language_codes'));
    }

    public function parseItemData($itemData = [])
    {
        return $this->_parseDoc($itemData['xml']);
    }

    private function _parseDoc($xml = null)
    {
        $dataItem = [];

        // Entity type
        // $type             = $xml->getElementsByTagName('Book-type')->item(0)->nodeValue;
        // $dataItem['type'] = $this->typesMap[$type];
        $dataItem['type'] = 3;

        $dataItem['title'] = $xml->getElementsByTagName('Title')->item(0)->nodeValue;
        // $dataItem['original_title'] = $dataItem['title'];

        // Authors
        // $dataItem['authors'] = [];
        // $entityRole = (count($dataItem['authors']) == 0 ? 1 : 2);
        // $dataItem['authors'][] = [
        //     'type' => 1, // person
        //     'first_name' => 'Demo First Name',
        //     'last_name' => 'Demo Last Name',
        //     'entity_role' => $entityRole,
        //     'pivot' => [
        //         'entity_role' => $entityRole,
        //     ],
        // ];
        // $dataItem['authors'][] = [
        //     'organisation_name' => 'Demo Organisation',
        //     'type' => 2, // organisation
        //     'entity_role' => $entityRole,
        //     'pivot' => [
        //         'entity_role' => $entityRole,
        //     ],
        // ];

        $dataItem['abstract'] = $xml->getElementsByTagName('Abstract')->item(0)->nodeValue;
        // $dataItem['original_abstract'] = $dataItem['abstract'];

        $dataItem['table_of_contents'] = strip_tags($xml->getElementsByTagName('Table-of-Contents')->item(0)->nodeValue);

        // Publisher
        // $dataItem['publisher_name']        = null;
        // $dataItem['publisher_url']         = null;
        // $dataItem['edition']               = null;
        $total_number_of_pages = $xml->getElementsByTagName('Total-number-pages')->item(0)->nodeValue;
        $dataItem['total_number_of_pages'] = (int) filter_var($total_number_of_pages, FILTER_SANITIZE_NUMBER_INT);
        // $dataItem['location']              = null;
        $dataItem['year']                  = $xml->getElementsByTagName('Year')->item(0)->nodeValue;

        // Reference
        $dataItem['isbn']  = $xml->getElementsByTagName('ISBN-LCCN-OCLC')->item(0)->nodeValue;
        $dataItem['eisbn'] = $xml->getElementsByTagName('E-ISBN')->item(0)->nodeValue;
        // $dataItem['lccn']  = null;
        // $dataItem['oclc']  = null;
        // $dataItem['doi']   = null;
        $dataItem['issn'] = $xml->getElementsByTagName('ISSN')->item(0)->nodeValue;
        $dataItem['eissn'] = $xml->getElementsByTagName('E-ISSN')->item(0)->nodeValue;
        $dataItem['url']   = $xml->getElementsByTagName('Book-Url')->item(0)->nodeValue;
        $dataItem['access_type'] = 1; // 1 = Open; 2 = Restricted
        $language = $xml->getElementsByTagName('language')->item(0)->nodeValue;
        $dataItem['language'] = array_get($this->languages, $language);
        $online_publication_date = trim($xml->getElementsByTagName('online-publication-date')->item(0)->nodeValue);
        if (!empty($online_publication_date))
        {
            $dataItem['online_publication_date'] = date('Y-m-d', strtotime($online_publication_date));
        }

        // Taxonomy
        $dataItem['keywords'] = $xml->getElementsByTagName('Subject')->item(0)->nodeValue;




        // $dataItem[''] = $xml->getElementsByTagName('Volume')->item(0)->nodeValue;
        // $dataItem[''] = $xml->getElementsByTagName('Country')->item(0)->nodeValue;
        // $dataItem[''] = $xml->getElementsByTagName('Category')->item(0)->nodeValue;
        // $dataItem[''] = $xml->getElementsByTagName('Book-Image')->item(0)->nodeValue;


        // sanitize & remove empty fields
        // foreach ($dataItem as $key => $value)
        // {
        //     if (!is_array($value) && empty(trim($value)))
        //     {
        //         // unset($dataItem[$key]);
        //     }
        //     else
        //     {
        //         if (is_array($value))
        //         {
        //             $dataItem[$key] = $value;
        //         }
        //         else
        //         {
        //             $dataItem[$key] = trim($value);
        //         }
        //     }
        // }

        return $dataItem;
    }

}


