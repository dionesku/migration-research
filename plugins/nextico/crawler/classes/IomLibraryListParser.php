<?php
namespace Nextico\Crawler\Classes;

use Config;
use Nextico\Crawler\Classes\BaseParser;

class IomLibraryListParser extends BaseParser
{

    public $apiId = 9;

    public $config = [
        'mappings' => [
            'total_items' => null,
            'items' => [
                'path' => 'items',
                'childrenParser' => IomLibraryItemParser::class,
            ]
        ],
    ];

    // Don't forget to update file plugins/nextico/crawler/classes/IomLibraryItemParser.php too
    public $typesMap = [
        // 'Electronic copy only' => 2, // Journal article
        'Electronic copy only'                 => 3, // Book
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

        foreach ($itemsXml->getElementsByTagName('item') as $key => $record)
        {
            $data['items'][$key]['xmlRecord'] = $record;
        }

        return parent::parse($data);
    }



}

