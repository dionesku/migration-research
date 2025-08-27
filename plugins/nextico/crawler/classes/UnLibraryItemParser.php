<?php namespace Nextico\Crawler\Classes;

use Illuminate\Support\Carbon;
use October\Rain\Database\Collection;
use Config;
use Nextico\Crawler\Classes\BaseParser;
use October\Rain\Exception\ApplicationException;

class UnLibraryItemParser extends BaseParser
{

    public $apiId = 7;

    public $config = [
        'mappings' => [
            'xml' => 'xmlRecord',
        ],
        'postParseCallback' => 'parseItemData',
    ];


    public function __construct($config = [])
    {
        $config = array_merge_recursive($this->config, $config);
        parent::__construct($this->apiId, $config);
    }

    public function parseItemData($itemData = [])
    {
        $xml = $itemData['xml'];

        // $data = $this->_marcxml($xml);
        $data = $this->_mods($xml);

        return $data;
    }

    private function _marcxml($xml = null)
    {
        $data = [];

        foreach ($xml->getElementsByTagName('controlfield') as $key => $controlfield) {
            $data['controlfield'][] = [
                'tag'   => $controlfield->getAttribute('tag'),
                'value' => $controlfield->nodeValue,
            ];
        }

        foreach ($xml->getElementsByTagName('datafield') as $datafieldKey => $datafield) {
            $tag = trim($datafield->getAttribute('tag'));
            $data['datafields'][$datafieldKey] = [
                'attributes' => [
                    'tag'  => $tag,
                    'ind1' => trim($datafield->getAttribute('ind1')),
                    'ind2' => trim($datafield->getAttribute('ind2')),
                ],
                'subfields' => [],
            ];
            foreach ($datafield->getElementsByTagName('subfield') as $subfieldKey => $subfield) {
                $tmp = [
                    'code' => trim($subfield->getAttribute('code')),
                    'value' => trim($subfield->nodeValue),
                ];
                $data['datafields'][$datafieldKey]['subfields'][$tmp['code']] = $tmp['value'];
            }
        }

        return $data;
    }

    private function _mods($xml = null)
    {
        $dataItem = [
            'type'    => 8, // Report
            'authors' => [], // Authors
        ];

        // get Report > Title
        foreach ($xml->getElementsByTagNameNS('http://www.loc.gov/mods/v3', 'titleInfo') as $k => $v)
        {
            // get only the first occurence
            if (!isset($dataItem['title']) && empty($v->getAttribute('type')))
            {
                $nonSort    = $v->getElementsByTagName('nonSort');
                $title      = $v->getElementsByTagName('title');
                $subTitle   = $v->getElementsByTagName('subTitle');
                $partNumber = $v->getElementsByTagName('partNumber');
                $formattedTitle  = ($nonSort->length > 0 ? trim($nonSort->item(0)->nodeValue) . ' ' : '');
                $formattedTitle .= ($title->length > 0 ? trim($title->item(0)->nodeValue) : '');
                $formattedTitle .= ($subTitle->length > 0 ? ' ' . trim($subTitle->item(0)->nodeValue) : '');
                $formattedTitle .= ($partNumber->length > 0 ? ' ' . trim($partNumber->item(0)->nodeValue) : '');
                $dataItem['title'] = $formattedTitle;
            }
        }

        // get Report > Summary in english
        $abstract = $xml->getElementsByTagName('abstract');
        if ($abstract->length == 1) {
            $dataItem['abstract'] = trim($abstract->item(0)->nodeValue);
        }

        // get Publisher > Name --- originalInfo > publisher
        if ($xml->getElementsByTagName('publisher')->length > 0) {
            $dataItem['publisher_name'] = $xml->getElementsByTagName('publisher')->item(0)->nodeValue;
        }

        // get Publisher > URL
        // foreach ($xml->getElementsByTagName('url') as $k => $v) {
        //     if ($v->getAttribute('access') == 'object in context') {
        //         $dataItem['publisher_url'] = trim($v->nodeValue);
        //         break;
        //     }
        // }

        // get Publisher > Location
        $locations = [];
        foreach ($xml->getElementsByTagName('placeTerm') as $k => $v) {
            if ($v->getAttribute('type') == 'text') {
                $locations[] = trim(str_replace(array('[',']') , '', trim($v->nodeValue)));
            }
        }
        if (!empty($locations)) {
            $dataItem['location'] = implode(', ', $locations);
        }

        // get Publisher > Year
        foreach ($xml->getElementsByTagName('dateIssued') as $k => $v) {
            if (empty($v->getAttribute('encoding'))) {
                // $dataItem['year'] = trim($v->nodeValue);
                $dataItem['year'] = $this->getYearFromString(trim($v->nodeValue));
                break;
            }
        }

        // get Reference > ISSN/ISBN
        foreach ($xml->getElementsByTagName('identifier') as $k => $v) {
            if ($v->getAttribute('type') == 'issn' && !isset($dataItem['issn'])) {
                $dataItem['issn'] = trim($v->nodeValue);
            }
            elseif ($v->getAttribute('type') == 'isbn' && !isset($dataItem['isbn'])) {
                $dataItem['isbn'] = trim($v->nodeValue);
            }
        }

        // get Reference > Original Link
        foreach ($xml->getElementsByTagName('url') as $k => $v) {
            if ($v->getAttribute('access') == 'object in context') {
                $dataItem['url'] = trim($v->nodeValue);
                break;
            }
        }

        // get Reference > Access Type
        $dataItem['access_type'] = 1; // Open

        // get Reference > language
        foreach ($xml->getElementsByTagName('languageOfCataloging') as $k => $v) {
            if (!isset($dataItem['language'])) {
                $lang = trim($v->getElementsByTagName('languageTerm')->item(0)->nodeValue);
                $dataItem['language'] = substr($lang, 0, 2);
                break;
            }
        }

        // get Reference > Online Publication Date
        // $dataItem['online_publication_date'] = null;

        // get Report > Authors
        foreach ($xml->childNodes as $k => $v) {
            if ($v->nodeName == 'name') {
                $type = $v->getAttribute('type');
                if (!in_array($type, ['personal', 'corporate'])) {
                    continue;
                }
                $entityRole = (count($dataItem['authors']) == 0 ? 1 : 2);
                if ($type == 'personal') {
                    $name = array_map('trim', explode(',', $v->getElementsByTagName('namePart')->item(0)->nodeValue));
                    $dataItem['authors'][] = [
                        'last_name' => $name[0],
                        'first_name' => (isset($name[1]) && !empty($name[1]) ? $name[1] : $name[0]),
                        'type' => 1,
                        'entity_role' => $entityRole,
                        'pivot' => [
                            'entity_role' => $entityRole,
                        ],
                    ];
                }
                elseif ($type == 'corporate') {
                    $dataItem['authors'][] = [
                        'organisation_name' => trim($v->getElementsByTagName('namePart')->item(0)->nodeValue),
                        'type' => 2,
                        'entity_role' => $entityRole,
                        'pivot' => [
                            'entity_role' => $entityRole,
                        ],
                    ];
                }
            }
        }

        return $dataItem;
    }

    public function getYearFromString($str)
    {
        preg_match_all('#[0-9]{4}+#', $str, $matches);

        if (isset($matches[0][0])) {
            $str = $matches[0][0];
        }
        elseif (is_numeric($str)) {
            $str = substr($str, 0, 4);
        }
        else {
            $str = null;
        }

        return $str;
    }


}
