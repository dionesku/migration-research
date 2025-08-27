<?php

namespace Nextico\Crawler\Classes;

use Config;
use Nextico\Crawler\Classes\BaseParser;

class CrossrefListParser extends BaseParser
{

    public $apiId = 4;

    public $config = [

        'mappings' => [
            'total_items' => 'message > total-results',
            'next_cursor' => 'message > next-cursor',
            'items'    => [
                'path' => 'message > items',
                'childrenParser' => CrossrefItemParser::class,
            ]
        ],

    ];

    public function __construct($config = [])
    {
        $config = array_merge_recursive($this->config, $config);
        parent::__construct($this->apiId, $config);
    }
}
