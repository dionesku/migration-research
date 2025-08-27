<?php

return [

    1 => [
        'id' => 1,
        'name' => 'Scopus Generic Query Crawler',
        'type' => 'ScopusListCrawler',
        'class' => '\Nextico\Crawler\Classes\ScopusListCrawler',
        'apiId' => 1,
        'allowCronUpdates' => false,

    ],
    2 => [
        'id' => 2,
        'name' => 'Scopus Crawler By Publication Name',
        'type' => 'ScopusCrawlerByPublicationName',
        'class' => '\Nextico\Crawler\Classes\ScopusCrawlerByPublicationName',
        'apiId' => 1,
        'allowCronUpdates' => false,
    ],
    3 => [
        'id' => 3,
        'name' => 'Scopus Crawler By Publication ID',
        'type' => 'ScopusCrawlerByPublicationId',
        'class' => '\Nextico\Crawler\Classes\ScopusCrawlerByPublicationId',
        'apiId' => 1,
        'allowCronUpdates' => false,
    ],

    4 => [
        'id' => 4,
        'name' => 'Unpaywall Item Crawler by DOI',
        'type' => 'UnpaywallItemCrawler',
        'class' => '\Nextico\Crawler\Classes\UnpaywallItemCrawler',
        'apiId' => 2,
        'allowCronUpdates' => false,
    ],

    5 => [
        'id' => 5,
        'name' => 'Scopus Complex Query Crawler',
        'type' => 'ScopusCrawlerComplexQuery',
        'class' => '\Nextico\Crawler\Classes\ScopusCrawlerComplexQuery',
        'apiId' => 1,
        'allowCronUpdates' => false,
    ],

    6 => [
        'id' => 6,
        'name' => 'KCMD List Crawler',
        'type' => 'KcmdListCrawler',
        'class' => '\Nextico\Crawler\Classes\KcmdListCrawler',
        'apiId' => 3,
        'allowCronUpdates' => false,
    ],

    7 => [
        'id' => 7,
        'name' => 'Crossref List Crawler',
        'type' => 'CrossrefListCrawler',
        'class' => '\Nextico\Crawler\Classes\CrossrefListCrawler',
        'apiId' => 4,
        'allowCronUpdates' => true,
    ],

    8 => [
        'id' => 8,
        'name' => 'Crossref Journal Articles Crawler by Journal ISSN',
        'type' => 'CrossrefJournalArticlesByISSNCrawler',
        'class' => '\Nextico\Crawler\Classes\CrossrefJournalArticlesByISSNCrawler',
        'apiId' => 4,
        'allowCronUpdates' => true,
    ],

    9 => [
        'id' => 9,
        'name' => 'Crossref Item Crawler by DOI',
        'type' => 'CrossrefItemCrawler',
        'class' => '\Nextico\Crawler\Classes\CrossrefItemCrawler',
        'apiId' => 4,
        'allowCronUpdates' => false,
    ],

    10 => [
        'id' => 10,
        'name' => 'Scopus Item Crawler by DOI',
        'type' => 'ScopusCrawlerByDOI',
        'class' => '\Nextico\Crawler\Classes\ScopusCrawlerByDOI',
        'apiId' => 1,
        'allowCronUpdates' => false,
    ],

    11 => [
        'id' => 11,
        'name' => 'WoS Crawler by ISSN',
        'type' => 'WOSJournalArticlesByISSNCrawler',
        'class' => '\Nextico\Crawler\Classes\WOSJournalArticlesByISSNCrawler',
        'apiId' => 6,
        'allowCronUpdates' => true,
    ],

    12 => [
        'id' => 12,
        'name' => 'WoS Crawler by QUERY',
        'type' => 'WOSJournalArticlesByQueryCrawler',
        'class' => '\Nextico\Crawler\Classes\WOSJournalArticlesByQueryCrawler',
        'apiId' => 6,
        'allowCronUpdates' => true,
    ],

    13 => [
        'id' => 13,
        'name' => 'UN Library List Crawler',
        'type' => 'UnLibraryListCrawler',
        'class' => '\Nextico\Crawler\Classes\UnLibraryListCrawler',
        'apiId' => 7,
        'allowCronUpdates' => false,
    ],

    14 => [
        'id' => 14,
        'name' => 'EUI Library List Crawler',
        'type' => 'EuiLibraryListCrawler',
        'class' => '\Nextico\Crawler\Classes\EuiLibraryListCrawler',
        'apiId' => 8,
        'allowCronUpdates' => false,
    ],

    15 => [
        'id' => 15,
        'name' => 'IOM Library List Crawler',
        'type' => 'IomLibraryListCrawler',
        'class' => '\Nextico\Crawler\Classes\IomLibraryListCrawler',
        'apiId' => 9,
        'allowCronUpdates' => false,
    ],

    16 => [
        'id' => 16,
        'name' => 'Crossref Item Crawler by Bibliographic Info',
        'type' => 'CrossrefItemCrawlerByBibliographicInfo',
        'class' => '\Nextico\Crawler\Classes\CrossrefItemCrawlerByBibliographicInfo',
        'apiId' => 4,
        'allowCronUpdates' => false,
    ],

    // Doesn't work from the backend since the API returns a single file 
    // with all the data and it's 14MB + in size
    // we need to run this on a locally downloaded file, from command line
    17 => [
        'id' => 17,
        'name' => 'Ethmig Item Crawler from XML',
        'type' => 'EthmigListCrawler',
        'class' => '\Nextico\Crawler\Classes\EthmigListCrawler',
        'apiId' => 10,
        'allowCronUpdates' => false,
    ],


];
