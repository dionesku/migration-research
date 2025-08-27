<?php
namespace Nextico\Crawler\Classes;

use Illuminate\Support\Carbon;
use October\Rain\Database\Collection;
use Config;
use Nextico\Crawler\Classes\BaseParser;
use October\Rain\Exception\ApplicationException;

class EuiLibraryItemParser extends BaseParser
{

    public $apiId = 8;

    public $config = [
        'mappings' => [
            'xml' => 'xmlRecord',
        ],
        'postParseCallback' => 'parseItemData',
    ];

    // Don't forget to update file plugins/nextico/crawler/classes/EuiLibraryListParser.php too
    public $typesMap = [
        'Article'              => 2, // Journal article
        'Book'                 => 3, // Book
        'Contribution to book' => 4, // Book chapter
        'Working Paper'        => 6, // Working Paper
        'Technical Report'     => 8, // Report
        'Data Set'             => 10, // Data set
        'Thesis'               => 13, // Doctoral dissertation
    ];

    public function __construct($config = [])
    {
        $config = array_merge_recursive($this->config, $config);
        parent::__construct($this->apiId, $config);
    }

    public function parseItemData($itemData = [])
    {
        return $this->_parseDoc($itemData['xml']);
    }

    private function _parseDoc($xml = null)
    {
        $dataItem = [];

        foreach ($xml->getElementsByTagName('arr') as $tagKey => $tag)
        {
            $attributeName = $tag->getAttribute('name');

            // Entity type
            if ($attributeName == 'dc.type')
            {
                $type                 = $tag->getElementsByTagName('str')->item(0)->nodeValue;
                $dataItem['type']     = $this->typesMap[$type];
                $dataItem['typeText'] = $type;
            }


            // Article, Book, Book chapter, Data set, Report, Workng paper, Doctoral dissetation
            // English title/Original title :: title/original_title :: title = dc.title
            if ($attributeName == 'title')
            {
                $dataItem['title'] = $tag->getElementsByTagName('str')->item(0)->nodeValue;
                // $dataItem['original_title'] = $tag->getElementsByTagName('str')->item(0)->nodeValue;
            }

            // Article, Book, Book chapter, Data set, Report, Workng paper, Doctoral dissetation
            // Author(s) or Editor(s) :: authors :: authors = dc.contributor.author
            elseif ($attributeName == 'author')
            {
                $dataItem['authors'] = [];
                foreach ($tag->getElementsByTagName('str') as $authorKey => $author)
                {
                    $entityRole = (count($dataItem['authors']) == 0 ? 1 : 2);
                    $authorArr = array_map('trim', explode(',', $author->nodeValue));
                    if (count($authorArr) == 2) {
                        $dataItem['authors'][] = [
                            'first_name' => $authorArr[1],
                            'last_name' => $authorArr[0],
                            'type' => 1,
                            'entity_role' => $entityRole,
                            'pivot' => [
                                'entity_role' => $entityRole,
                            ],
                        ];
                    }
                    else {
                        $dataItem['authors'][] = [
                            'organisation_name' => trim($author->nodeValue),
                            'type' => 2,
                            'entity_role' => $entityRole,
                            'pivot' => [
                                'entity_role' => $entityRole,
                            ],
                        ];
                    }
                }
            }

            // Article, Book, Book chapter, Data set, Report, Workng paper, Doctoral dissetation
            // Summary in english && Original summary :: dc.description.abstract
            elseif ($attributeName == 'dc.description.abstract')
            {
                $lines = [];
                foreach ($tag->getElementsByTagName('str') as $abstractKey => $abstract)
                {
                    $lines[] = trim($abstract->nodeValue);
                }
                if (!empty($lines)) {
                    $dataItem['abstract'] = implode("\n\r", $lines);
                    $dataItem['original_abstract'] = $dataItem['abstract'];
                }
            }

            // Article, Book, Book chapter, Data set, Report, Workng paper, Doctoral dissetation
            // Publisher > Name :: publisher_name :: dc.publisher
            elseif ($attributeName == 'dc.publisher')
            {
                foreach ($tag->getElementsByTagName('str') as $tagKey => $tag) {
                    $dataItem['publisher_name'] = $tag->nodeValue;
                }
            }

            // Article, Book, Book chapter, Data set, Report, Workng paper, Doctoral dissetation
            // Publisher > Year :: year :: dc.date.issued
            elseif ($attributeName == 'dc.date.issued')
            {
                foreach ($tag->getElementsByTagName('str') as $tagKey => $tag) {
                    $dataItem['year'] = $this->getYearFromString(trim($tag->nodeValue));
                    break;
                }
            }

            // Article, Book, Book chapter, Data set, Report, Workng paper, Doctoral dissetation
            // Reference > ISBN :: isbn :: dc.identifier.isbn
            elseif ($attributeName == 'dc.identifier.isbn')
            {
                foreach ($tag->getElementsByTagName('str') as $key => $row) {
                    if ($key == 0) {
                        $tmp = array_map('trim', explode(' - ', $row->nodeValue));
                        if (count($tmp) == 2) {
                            $dataItem['isbn'] = $tmp[0];
                            $dataItem['eisbn'] = $tmp[1];
                        }
                        else {
                            $dataItem['isbn'] = $row->nodeValue;
                        }
                    }
                    elseif ($key == 1) {
                        $dataItem['eisbn'] = $row->nodeValue;
                    }
                    elseif ($key == 2) {
                        break;
                    }
                }
            }

            // Article, Book, Book chapter, Data set, Report, Workng paper, Doctoral dissetation
            // Reference > ISSN :: issn :: dc.identifier.issn
            elseif ($attributeName == 'dc.identifier.issn')
            {
                foreach ($tag->getElementsByTagName('str') as $key => $row) {
                    if ($key == 0) {
                        $tmp = array_map('trim', explode(' - ', $row->nodeValue));
                        if (count($tmp) == 2) {
                            $dataItem['issn'] = $tmp[0];
                            $dataItem['eissn'] = $tmp[1];
                        }
                        else {
                            $dataItem['issn'] = $row->nodeValue;
                        }
                    }
                    elseif ($key == 1) {
                        $dataItem['eissn'] = $row->nodeValue;
                    }
                    elseif ($key == 2) {
                        break;
                    }
                }
            }

            // Article, Book, Book chapter, Data set, Report, Workng paper, Doctoral dissetation
            // Reference > DOI :: doi :: dc.identifier.doi
            elseif ($attributeName == 'dc.identifier.doi')
            {
                foreach ($tag->getElementsByTagName('str') as $key => $row) {
                    $dataItem['doi'] = $row->nodeValue;
                    break;
                }
            }

            // Article, Book, Book chapter, Data set, Report, Workng paper,
            // Reference > Language :: language :: dc.language.iso
            elseif ($attributeName == 'dc.language.iso')
            {
                foreach ($tag->getElementsByTagName('str') as $key => $row) {
                    $dataItem['language'] = $row->nodeValue;
                    break;
                }
            }

            // Article, Book, Book chapter, Report, Workng paper,
            // Reference > Online Publication Date :: online_publication_date :: dc.date.available
            elseif ($attributeName == 'dc.date.available')
            {
                foreach ($tag->getElementsByTagName('str') as $key => $row) {
                    // use this method because there are dates until year of 1970
                    $dataItem['online_publication_date'] = substr($row->nodeValue, 0, 10);
                    break;
                }
            }

            // Book chapter,
            // Volume > English title :: parent_data_title :: dc.identifier.citation
            elseif ($attributeName == 'dc.identifier.citation')
            {
                foreach ($tag->getElementsByTagName('str') as $key => $row) {
                    $dataItem['parent_data_title'] = $row->nodeValue;
                    break;
                }
            }

            // Article,
            // Journal > Name :: parent_data_title :: dc.relation.ispartof
            elseif ($attributeName == 'dc.relation.ispartof')
            {
                foreach ($tag->getElementsByTagName('str') as $key => $row) {
                    $dataItem['parent_data_title'] = $row->nodeValue;
                    break;
                }
            }

            // Report, Workng paper, Doctoral dissetation
            // Publisher > Report series :: parent_data_title :: dc.relation.ispartofseries (toate, cu virgula intre ele)
            elseif ($attributeName == 'dc.relation.ispartofseries')
            {
                $lines = [];
                foreach ($tag->getElementsByTagName('str') as $tagKey => $tag) {
                    $lines[] = $tag->nodeValue;
                }
                if (!empty($lines)) {
                    $dataItem['parent_data_title'] = implode(', ', $lines);
                }
            }

            // Article, Book, Book chapter, Data set, Workng paper,
            // Reference > Original Link :: url :: dc.identifier.uri
            elseif ($attributeName == 'dc.identifier.uri')
            {
                foreach ($tag->getElementsByTagName('str') as $key => $row) {
                    $dataItem['url'] = $row->nodeValue;
                    break;
                }
            }

            // Report,
            // Reference > Original Link :: url :: dc.relation.uri (primul)
            elseif ($attributeName == 'dc.relation.uri')
            {
                foreach ($tag->getElementsByTagName('str') as $key => $row) {
                    $dataItem['url'] = $row->nodeValue;
                    break;
                }
            }

            // Article, Book, Book chapter, Data set, Workng paper,
            // Reference > Access type :: access_type :: dc.rights
            elseif ($attributeName == 'dc.rights')
            {
                foreach ($tag->getElementsByTagName('str') as $key => $row) {
                    $str = $row->nodeValue;
                    if (!empty($str) && stripos($str, 'open') !== false) {
                        $dataItem['access_type'] = 1; // Open
                    }
                    elseif (!empty($str) && stripos($str, 'restricted') !== false) {
                        $dataItem['access_type'] = 2; // Restricted
                    }
                    break;
                }
            }

            // Book,
            // About > Table of contents :: table_of_contents :: dc.description.tableofcontents
            elseif ($attributeName == 'dc.description.tableofcontents')
            {
                foreach ($tag->getElementsByTagName('str') as $key => $row) {
                    $dataItem['table_of_contents'] = trim($row->nodeValue);
                    break;
                }
            }

            // Article,
            // Journal > Issue :: issue :: dc.identifier.issue
            elseif ($attributeName == 'dc.identifier.issue')
            {
                foreach ($tag->getElementsByTagName('str') as $key => $row) {
                    $dataItem['issue'] = $row->nodeValue;
                    break;
                }
            }

            // Article,
            // Journal > Volume :: volume :: dc.identifier.volume
            elseif ($attributeName == 'dc.identifier.volume')
            {
                foreach ($tag->getElementsByTagName('str') as $key => $row) {
                    $dataItem['volume'] = $row->nodeValue;
                    break;
                }
            }

            // Article,
            // Journal > Pages :: page_numbers :: dc.identifier.startpage
            elseif ($attributeName == 'dc.identifier.startpage')
            {
                foreach ($tag->getElementsByTagName('str') as $key => $row) {
                    $dataItem['startPage'] = $row->nodeValue;
                    break;
                }
            }

            // Article,
            // Journal > Pages :: page_numbers :: dc.identifier.endpage
            elseif ($attributeName == 'dc.identifier.endpage')
            {
                foreach ($tag->getElementsByTagName('str') as $key => $row) {
                    $dataItem['endPage'] = $row->nodeValue;
                    break;
                }
            }

            // Data set,
            // Data set ID :: dataset_id :: dc.identifier.other
            elseif ($attributeName == 'dc.identifier.other')
            {
                foreach ($tag->getElementsByTagName('str') as $key => $row) {
                    $dataItem['dataset_id'] = $row->nodeValue;
                    break;
                }
            }

        }

        // fix page_numbers key
        if (isset($dataItem['startPage']) && isset($dataItem['endPage'])) {
            $dataItem['page_numbers'] = $dataItem['startPage'] . ' - ' . $dataItem['endPage'];
            unset($dataItem['startPage']);
            unset($dataItem['endPage']);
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


