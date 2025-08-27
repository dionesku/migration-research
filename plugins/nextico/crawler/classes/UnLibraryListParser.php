<?php namespace Nextico\Crawler\Classes;

use Config;
use Nextico\Crawler\Classes\BaseParser;

class UnLibraryListParser extends BaseParser
{

    public $apiId = 7;

    public $config = [
        'mappings' => [
            'total_items' => null,
            'items'    => [
                'path' => 'items',
                'childrenParser' => UnLibraryItemParser::class,
            ]
        ],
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

        // use MARCXML xml type
        // foreach ($itemsXml->getElementsByTagName('record') as $key => $record)
        // {
        //     $data['items'][$key]['xmlRecord'] = $record;
        // }

        // use MODS xml type
        foreach ($itemsXml->getElementsByTagName('mods') as $key => $record)
        {
            $data['items'][$key]['xmlRecord'] = $record;
        }

        return parent::parse($data);
    }

}

