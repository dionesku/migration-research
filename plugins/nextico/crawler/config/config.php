<?php

return [
    'source_types' => [
        1 => 'HTML',
        2 => 'API',
    ],
    'parser_types' => [
        '1' => 'Items List',
        '2' => 'Item',
    ],

    // cache
    'api_cache_store' => env( 'API_CACHE_STORE', 'apicache'),
    // 'api_cache_time' => env( 'API_CACHE_TIME', 30), // 30 minutes
    'api_cache_time' => env( 'API_CACHE_TIME', 1800), // 30 minutes

    // cache for the DOI code resolver
    'urls_cache_store' => env( 'URLS_CACHE_STORE', 'urls_cache'),
    'urls_cache_time' => env( 'URLS_CACHE_TIME', 0), // 90 days

    // id of public google doc to get the list of crossref journals and book series from
    'crossref_googledoc_id' => '',

    'crawl_report_email_receivers' => [
        [
            'email' => 'temo@email.com', 
            'name' => 'Temp Email',
        ],
    ],
];
