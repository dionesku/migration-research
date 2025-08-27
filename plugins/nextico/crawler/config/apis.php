<?php

/**
 * Config file for the API Sources
 * Add here endpoints, keys etc.
 */

return [

    2 => [
        'id' => 2,
        'name' => 'Unpaywall',
        'privateKey' => '',
        'baseUrl' => 'https://api.unpaywall.org/v2/',
        'headers' => [],
        'email' => 'temp@email.com',
    ],
    3 => [
        'id' => 3,
        'name' => 'Kcmd',
        'privateKey' => '',
        'baseUrl' => 'https://bluehub.jrc.ec.europa.eu/catalogues/',
        'headers' => [],
    ],
    4 => [
        'id' => 4,
        'name' => 'CrossRef',
        'privateKey' => '',
        'baseUrl' => 'https://api.crossref.org/',
        'headers' => [
            'User-Agent' => 'CrossMigration/1.1 (http://www.crossmigration.eu mailto:temp@email.com) CrossMigration/1.1',
        ],
    ],
    
    7 => [
        'id' => 7,
        'name' => 'UN Library',
        'privateKey' => '',
        'baseUrl' => 'https://digitallibrary.un.org/',
        'headers' => [],
    ],
    8 => [
        'id' => 8,
        'name' => 'EUI Library',
        'privateKey' => '',
        'baseUrl' => 'https://cadmus.eui.eu/',
        'headers' => [],
    ],
    9 => [
        'id' => 9,
        'name' => 'IOM Library',
        'privateKey' => '',
        'baseUrl' => 'https://publications.iom.int/',
        'headers' => [],
    ],
    10 => [
        'id' => 10,
        'name' => 'Ethmig',
        'privateKey' => '',
        'baseUrl' => 'https://registry.ethmigsurveydatahub.eu/',
        'headers' => [],
    ],

];