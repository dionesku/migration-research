<?php namespace Nextico\Crawler\Classes;

use Config;
use Nextico\Crawler\Classes\BaseParser;

class EthmigListParser extends BaseParser
{
    public $apiId = 10;

    public $config = [
        'mappings' => [
            'total_items' => null,
            'items'    => [
                'path' => 'items',
                'childrenParser' => EthmigItemParser::class,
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

        $maxItems = 3000; 
        // $maxItems = 20; 
        $rows = 0;
        foreach ($itemsXml->getElementsByTagName('codeBook') as $key => $record)
        {
            $data['items'][$key]['xmlRecord'] = $record;
            $rows++;

            if($rows >= $maxItems) {
                break;
            }
        }

        $returnData = parent::parse($data);

        return $returnData;
    }

}

