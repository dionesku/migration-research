<?php
namespace Nextico\Crawler\Classes;

use Config;
use Nextico\Crawler\Classes\BaseParser;

class EuiLibraryListParser extends BaseParser
{

    public $apiId = 8;

    public $config = [
        'mappings' => [
            'total_items' => null,
            'items' => [
                'path' => 'items',
                'childrenParser' => EuiLibraryItemParser::class,
            ]
        ],
    ];

    // Don't forget to update file plugins/nextico/crawler/classes/EuiLibraryItemParser.php too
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


    /**
     * Parse the $data and extract the elements according to the config patterns
     * @param array $data
     * @return array
     * @throws ApplicationException
     */
    public function parse($responseData)
    {
        $data = [
            'items' => [],
        ];

        $itemsXml = new \DOMDocument();
        $itemsXml->loadXML($responseData);

        foreach ($itemsXml->getElementsByTagName('doc') as $key => $record)
        {
            foreach ($record->getElementsByTagName('arr') as $tagKey => $tag)
            {
                // Detect entity type
                if ($tag->getAttribute('name') == 'dc.type')
                {
                    if (array_key_exists($tag->getElementsByTagName('str')->item(0)->nodeValue, $this->typesMap))
                    {
                        $data['items'][]['xmlRecord'] = $record;
                        break;
                    }
                }
            }
        }

        return parent::parse($data);
    }



}

