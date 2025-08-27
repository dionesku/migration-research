<?php

namespace Nextico\Crawler\Controllers;

use Backend\Classes\Controller;
use BackendMenu;
use Config;
use Illuminate\Support\Facades\Cache;
use October\Rain\Database\Collection;
use DB;
use Nextico\Crawler\Classes\Common\Crawler;
use Nextico\Crawler\Models\Crawler as CrawlerModel;
use Nextico\Crawler\Models\ItemIndexData as ItemIndexDataModel;
use Nextico\Structure\Models\ItemBase;

class Crawlers extends Controller
{

    public static $totalCrawlersItems;
    public static $totalCrawlersLayerOneItems;
    public static $lastRunCrawlersItems;
    public static $lastRunCrawlersLayerOneItems;


    public $implement = [
        'Backend\Behaviors\ListController',
        'Backend\Behaviors\FormController',
    ];

    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';

    public $requiredPermissions = [
        'manage_sources'
    ];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Nextico.Crawler', 'main-menu-item', 'side-menu-item2');
    }

    public function getCrawlerTypes()
    {
        $crawlers = CrawlerModel::getCrawlers();

        dd($crawlers);
    }

    public function formExtendFields($form)
    {
        $crawlerModel = $form->model;
        $crawlers = CrawlerModel::getCrawlers();

        foreach ($crawlers as $crawler) {
            $crawlerType = $crawler['type'];
            $crawlerInstance = CrawlerModel::getCrawlerInstance($crawlerType);

            if ($crawlerInstance->formFields) {

                foreach ($crawlerInstance->formFields as $k => $v) {
                    $form->addTabFields([
                        'params[' . $crawlerType . '][' . $k . ']' => $v
                    ]);
                }

                $form->addTabFields([
                    'params[' . $crawlerType . '][force_layer_1]' => [
                        'tab' => 'Main',
                        'label' => 'Force Layer 1',
                        'commentAbove' => 'If checked, all items imported by this crawler will be forcefuly assigned Layer 1, regardless the matching against Layer 1 query',
                        'type' => 'checkbox',
                        'dependsOn' => [
                            'type',
                        ],
                        'trigger' => [
                            'action' => 'show',
                            'field' => 'type',
                            'condition' => 'value[' . $crawlerType . ']',
                        ],
                    ]
                ]);
            }
        }

        // add the Cron Active checkbox for crawlers that have the config allowCronUpdates set to true
        $cronEabled = [];
        foreach ($crawlers as $crawler) {
            if (array_get($crawler, 'allowCronUpdates')) {
                $cronEabled[] = 'value[' . $crawler['type'] . ']';
            }
        }
        if (!empty($cronEabled)) {
            $form->addTabFields([
                'cron_active' => [
                    'tab' => 'Main',
                    'label' => 'Run automatically with Crons',
                    'commentAbove' => 'If checked, this crawler will be run automatically every time the auto-updates Cron runs',
                    'type' => 'checkbox',
                    'dependsOn' => [
                        'type',
                    ],
                    'trigger' => [
                        'action' => 'show',
                        'field' => 'type',
                        'condition' => implode(' || ', $cronEabled),
                    ],
                ]
            ]);
        }

        $this->onPreviewCrawledItems($crawlerModel->id);
    }

    public function onPreviewCrawledItems($id = null)
    {
        if ($id > 0) {
            $config = $this->makeConfig('$/nextico/crawler/models/crawler/item-columns.yaml');
            $config->model = new \Nextico\Structure\Models\ItemBase;
            $config->recordsPerPage = 20;

            $widget = $this->makeWidget('\Backend\Widgets\Lists', $config);

            $widget->bindEvent('list.extendQuery', function ($query) use ($id) {
                $query->where('crawler_id', $id);
            });

            $widget->bindToController();
            $this->vars['widget'] = $widget;

            // $widget->bindEvent('filter.extendQuery', function($query, $scope) {
            //     if($scope->scopeName == 'layer_1') {
            //         $query->where('layer_1', '=', 1);
            //     }
            // });
            // $filterConfig['scopes'] = [
            //     'layer_1' => [
            //         'label' => 'Layer',
            //         'type' => 'checkbox',
            //         'default' => 0,
            //         'conditions' => 'layer_1 = 1',
            //     ],
            // ];
            // $filterWidget = $this->makeWidget('\Backend\Widgets\Filter', $filterConfig);
            // $filterWidget->bindToController();
            // $this->vars['filterWidget'] = $filterWidget;
        }
    }

    public function onDeleteCrawledItems()
    {

        $crawlerId = post('crawlerId');
        if ($crawlerId > 0) {
            $items = ItemBase::where('crawler_id', $crawlerId)->get();
            foreach ($items as $item) {
                // $item->forceDelete(); // hard delete
                $item->delete(); // soft delete
            }
            $this->onPreviewCrawledItems($crawlerId);

            return [
                '#items-crawled-preview-holder' => self::makePartial('items-crawled-preview'),
            ];
        }
    }

    public static function generateWosISSNCrawlers()
    {
        $issnArray = [
            "1773-021X" =>    "Cahiers de l'URMIS",
            "2300-1682" =>    "Central and Eastern European Migration Review",
            "0264-2751" =>    "Cities - The International Journal of Urban Policy and Planning",
            "2040-4352" =>    "Crossings: Journal of Migration & Culture",
            "1461-7188" =>    "Group Processes and Intergroup Relations",
            "0949-4723" =>    "IMIS-Beiträge",
            "1744-0521" =>    "Immigrants and Minorities",
            "1747-9894" =>    "International Journal of Migration, Health and Social Care",
            "2363-9849" =>    "Journal for Deradicalization",
            "1843-5610" =>    "Journal of Identity and Migration Studies",
            "1556-2948" => "Journal of Immigrant and Refugee Studies",
            "1874-6365" =>    "Journal of International Migration and Integration",
            "1861-891X" =>    "Kölner Zeitschrift für Soziologie und Sozialpsychologie",
            "2574-1314" =>    "Migration and Society",
            "2199-8116" =>    "New diversities",
            "2051-3070" =>    "Oxford Monitor of Forced Migration",
            "1777-5418" =>    "Revue Europeenne des migrations internationales",
            "0039-2936" =>    "Studi Emigrazione",
            "1551-9627" =>    "TRANSIT",
            "2509-9485" =>    "Z'flucht - Zeitschrift für Flüchtlingsforschung - German Journal for Refugee Studies",
            "0003-1224" =>    "American Sociological Review",
            "0117-1968" =>    "Asian and Pacific Migration Journal",
            "1927-629X" =>    "Canadian Studies in Population",
            "1756-5529" => "Climate and Development",
            "1461-703X" =>    "Critical Social Policy",
            "1069-3971" =>    "Cross-Cultural Research",
            "1099-9809" =>    "Cultural Diversity and Ethnic Minority Psychology",
            "1533-7790" =>    "Demography",
            "1355-7858" =>    "Ethnicity and Health",
            "1571-8166" =>    "European Journal of Migration and Law",
            "1552-8014" =>    "Food Culture & Society",
            "1467-5986" =>    "Intercultural Education",
            "1477-2833" =>    "International Journal of Cultural Policy",
            "0147-1767" =>    "International Journal of Intercultural Relations",
            "1468-2435" =>    "International Migration",
            "1460-373X" =>    "International Political Science Review",
            "0021-9347" =>    "Journal of Black Studies",
            "1938-8934" =>    "Journal of Diversity in Higher Education",
            "1477-2280" =>    "Journal of European Integration",
            "1557-1920" =>    "Journal of Immigrant and Minority Health",
            "0725-6868" => "Journal of Intercultural Studies",
            "1075-4253" =>    "Journal of International Management",
            "2351-9924" =>    "Journal of Migration History",
            "0951-6328" =>    "Journal of Refugee Studies",
            "2330-2488" =>    "Journal on Migration and Human Security",
            "0927-5371" =>    "Labour Economics",
            "1747-7573" =>    "Language Culture and Curriculum",
            "0094-582X" =>    "Latin American Perspectives",
            "1476-3443" =>    "Latino Studies",
            "1469-8129" =>    "Nations and Nationalism",
            "1799-649X" =>    "Nordic Journal of Migration Research",
            "1862-2585" =>    "Österreichische Zeitschrift für Soziologie",
            "1460-2121" =>    "Oxford Review of Economic Policy",
            "1957-7966" =>    "Population",
            "1020-4067" =>    "Refugee Survey Quarterly",
        ];

        foreach ($issnArray as $k => $v) {

            // test if we already have this crawler
            $crawler = CrawlerModel::where('type', 'WOSJournalArticlesByISSNCrawler')
                ->where('params', 'like', '%' . $k . '%')
                ->first();

            if (empty($crawler)) {
                $crawler = new CrawlerModel;

                $crawler->type = 'WOSJournalArticlesByISSNCrawler';
                $crawler->title = 'WoS by ISSN - ' . $k . ' - ' . $v;
                $crawler->params = [
                    'WOSJournalArticlesByISSNCrawler' => [
                        'issn' => $k,
                        'start' => '1',
                        'rows' => '100',
                    ],
                ];
                $crawler->save();
            }
        }

        return response()->json($issnArray);
    }

    public static function updateCrossrefJournalsISSN()
    {
        $journalsConfig = self::getGoogleCrossrefJournalsConfig();

        foreach ($journalsConfig as $row) {

            if (isset($row['issn']) && !empty($row['issn']) && isset($row['eissn']) && !empty($row['eissn'])) {

                $sql = 'UPDATE nextico_structure_items SET eissn = ? WHERE issn = ? OR issn = ? ';
                DB::update($sql, [
                    $row['eissn'],
                    $row['issn'],
                    $row['eissn']
                ]);


                $sql = 'UPDATE nextico_structure_items SET issn = ? WHERE eissn = ? OR eissn = ? ';
                DB::update($sql, [
                    $row['issn'],
                    $row['issn'],
                    $row['eissn']
                ]);
            }
        }

        dd($journalsConfig);
    }


    public static function getGoogleCrossrefJournalsConfig()
    {

        if (!$journalsConfig = Cache::get('googleDocCrossrefJournals')) {

            $journalsConfig = [];
            $googleDocId = Config::get('nextico.crawler::crossref_googledoc_id');
            $googleDocUrl = 'https://spreadsheets.google.com/feeds/list/' . $googleDocId . '/1/public/values?alt=json';
            $data = file_get_contents($googleDocUrl);
            if (!empty($data)) {
                $data = json_decode($data, true);
            }
            $entries = $data['feed']['entry'];
            foreach ($entries as $row) {
                $entryConfig = [];
                if ($row['gsx$ymcrossrefissn']['$t']) {
                    $issn = $row['gsx$ymcrossrefissn']['$t'];
                    $entryConfig['issn'] = $issn;
                }
                if ($row['gsx$ymcrossrefe-issn']['$t']) {
                    $issn = $row['gsx$ymcrossrefe-issn']['$t'];
                    $entryConfig['eissn'] = $issn;
                }
                if (empty($entryConfig)) {
                    continue;
                }
                $entryConfig['title'] = $row['gsx$journal']['$t'];
                $entryConfig['rank'] = $row['gsx$votesnathanslistandonlinesurveyafterimiscoeconference']['$t'] ? $row['gsx$votesnathanslistandonlinesurveyafterimiscoeconference']['$t'] : 0;

                $journalsConfig[$issn] = $entryConfig;
            }

            Cache::set('googleDocCrossrefJournals', $journalsConfig, 120);
        }

        return $journalsConfig;
    }

    /**
     * Method to get the list of journals from the database
     * @return type
     */
    public static function getJournalsConfig()
    {
        $journals = DB::table('nextico_crawler_journals')->get();
        return $journals;
    }

    /**
     * Method to dynamically generate the crawler for Crossref existing Journals
     * taken from Nathan's Google Sheet
     * https://docs.google.com/spreadsheets/d/1WiibTcN5s5LC3DSwz-jcGu-ts2P-Vc2U8ZVABnnWR3w/edit?usp=sharing
     *
     * @return string
     */
    public static function generateCrossrefCrawlers()
    {

        //$crossrefCrawlers = Config::get('nextico.crawler::crossrefJournals');
        //$crossrefCrawlers = self::getJournalsConfig();
        $crossrefCrawlers = self::getGoogleCrossrefJournalsConfig();

        $count = 0;

        // disable all the crawler and enable just the ones we have in the current config
        DB::update('UPDATE nextico_crawler_crawlers SET cron_active = 0');

        $updates = [];

        foreach ($crossrefCrawlers as $journal) {

            $issn = isset($journal['issn']) ? $journal['issn'] : null;
            $eissn = isset($journal['eissn']) ? $journal['eissn'] : null;
            $journalTitle = $journal['title'];

            if ($issn == null && $eissn == null) {
                continue;
            }

            // if the issn doesn't have the dash in the middle
            if (strpos($issn, '-') === false) {
                $issnForQuery = substr_replace($issn, '%', 4, 0);
                $eissnForQuery = substr_replace($eissn, '%', 4, 0);
            } else {
                $issnForQuery = str_replace('-', '%', $issn);
                $eissnForQuery = str_replace('-', '%', $eissn);
            }

            $existingCrawler = CrawlerModel::where('type', 'CrossrefJournalArticlesByISSNCrawler')
                ->where(function ($query) use ($issnForQuery, $eissnForQuery) {
                    $query->where('params', 'like', '%"issn":"' . $issnForQuery . '"%')
                        ->orWhere('params', 'like', '%"issn":"' . $eissnForQuery . '"%');
                })
                ->first();

            if (empty($existingCrawler)) {
                $newCrawler = new CrawlerModel([
                    'type' => 'CrossrefJournalArticlesByISSNCrawler',
                    'title' => 'Crossreff Dynamic - ' . $journalTitle,
                    'cron_active' => 1,
                    'rank' => $journal['rank'],
                    'params' => array(
                        'ScopusListCrawler' =>
                        array(
                            'query' => '',
                            'start' => '0',
                        ),
                        'ScopusCrawlerByPublicationName' =>
                        array(
                            'publication_name' => '',
                            'start' => '0',
                        ),
                        'ScopusCrawlerByPublicationId' =>
                        array(
                            'publication_id' => '',
                            'start' => '0',
                        ),
                        'ScopusCrawlerByDOI' =>
                        array(
                            'doi' => '',
                        ),
                        'UnpaywallItemCrawler' =>
                        array(
                            'doi' => '',
                        ),
                        'ScopusCrawlerComplexQuery' =>
                        array(
                            'query' => '',
                            'date' => '',
                            'start' => '0',
                        ),
                        'KcmdListCrawler' =>
                        array(
                            'item_type' => 'data',
                            'start' => '0',
                            'rows' => '50',
                        ),
                        'CrossrefListCrawler' =>
                        array(
                            'item_type' => 'journal-article',
                            'query' => '',
                            'start' => '0',
                            'rows' => '50',
                        ),
                        'CrossrefJournalArticlesByISSNCrawler' =>
                        array(
                            'issn' => $issn,
                            'query' => '',
                            'start' => '0',
                            'rows' => '50',
                        ),
                        'CrossrefItemCrawler' =>
                        array(
                            'doi' => '',
                        ),
                    )

                ]);

                try {
                    $newCrawler->save();
                } catch (Exception $ex) {
                    dd($ex->getMessage());
                }
            } else {
                $updates[] = [
                    $count, $issn, $eissn,
                ];
                $existingCrawler->cron_active = 1;
                $existingCrawler->rank = $journal['rank'];
                $existingCrawler->save();
            }
            $count++;
        }

        return '<h1>' . $count . ' Crawlers Generated</h1>';
    }

    /**
     * Run a soft crawl on the Journal Crossref crawlers and get the total number of items for each
     *
     * @param bool $forceRefresh The method only crawls crawlers with empty total_items field; use this to force re-crawl all
     * @return string Result of the operation
     */
    public static function getCrossrefCrawlersTotals($crawlerId = 0, $forceRefresh = false)
    {
        $count = 0;
        $totalItems = 0;

        $baseQuery = CrawlerModel::where('type', 'CrossrefJournalArticlesByISSNCrawler');
        if ($crawlerId) {
            $baseQuery->where('id', $crawlerId);
        }
        $crawlers = $baseQuery->get();

        foreach ($crawlers as $crawler) {

            $crawlerTotalItems = $crawler->total_items;

            if (empty($crawlerTotalItems) || $forceRefresh) {
                $crawlerType = $crawler->type;
                $params['params'] = $crawler->params[$crawlerType];
                $params['params']['rows'] = 1;
                $params['parseData'] = true;
                $params['crawlerType'] = $crawlerType;

                $data = Crawler::deepCrawl($params, null, $forceRefresh);

                if (isset($data['total_items']) && $data['total_items'] > 0) {
                    $crawler->total_items = $crawlerTotalItems = $data['total_items'];
                    $crawler->save();
                }
            }

            $count++;
            $totalItems += $crawlerTotalItems;
        }
        return '<h1>Scaned ' . $count . ' Crossref Journal Crawlers</h1> <h2>Found a total of ' . $totalItems . ' Items.</h2>';
    }


    public function onCrawlPreview()
    {
        $crawlerType = post('Crawler.type');
        $crawlerId = post('crawlerId', null);

        if ($crawlerId) {
            $crawlerModel = CrawlerModel::find($crawlerId);
        }

        $config = [
            'params'        => post('Crawler.params.' . $crawlerType),
            'parseData'     => post('parseData', false),
            'importData'    => post('importData', false),
            'fullCrawl'     => post('fullCrawl', false),
            'crawlerType'   => $crawlerType,
            'crawlerModel'  => $crawlerModel,
        ];

        $res = Crawler::deepCrawl($config);

        $this->onPreviewCrawledItems($crawlerId);

        return [
            '#crawl-preview-holder' => self::makePartial('crawl-preview', compact('res')),
            '#items-crawled-preview-holder' => self::makePartial('items-crawled-preview'),
        ];
    }

    /**
     * Correct invalid DOIs containing double slash in the middle
     */
    public static function cleanDoiDoubleSlash()
    {
        Db::update('UPDATE nextico_structure_items SET doi = REPLACE(doi, "//", "/") WHERE doi LIKE "%//%"');
    }

    /**
     * Correct invalid DOIs containing double slash in the middle
     */
    public static function updateOriginalUrlDomain()
    {
        Db::update('UPDATE nextico_structure_items_index_data SET doi_api_item_original_url_domain = SUBSTRING_INDEX(SUBSTRING_INDEX(doi_api_item_original_url, "//", -1), "/", 1) WHERE doi_api_item_original_url_domain IS NULL OR doi_api_item_original_url_domain = ""');
    }


    /**
     * Update the nextico_structure_items_index_data with the missing DOI entries
     * from nextico_structure_items
     * @return string The number of DOIs inserted
     */
    public static function syncItemsDois()
    {
        $process = true;
        $count = 0;

        self::cleanDoiDoubleSlash();

        while ($process) {

            $items = Db::table('nextico_structure_items AS nsi')
                ->leftJoin('nextico_structure_items_index_data AS nsiid', 'nsi.doi', '=', 'nsiid.item_doi')
                ->select('nsi.doi')
                ->whereNotNull('nsi.doi')
                ->where('nsi.doi', '<>', '')
                ->whereNull('nsiid.item_doi')
                ->limit(600)
                ->get();

            if (count($items)) {

                $items->chunk(200)->each(function ($itemsChunk) use (&$count) {

                    $insertString = '';
                    $values = [];
                    foreach ($itemsChunk as $item) {
                        $insertString .= '(?), ';
                        $values[] = $item->doi;
                    }

                    $insertString = rtrim($insertString, ", ");
                    try {
                        \DB::insert('INSERT INTO nextico_structure_items_index_data (`item_doi`) VALUES ' . $insertString . ' ON DUPLICATE KEY UPDATE `item_doi`=VALUES(`item_doi`)', $values);
                        $count += count($itemsChunk);
                    } catch (\Exception $e) {
                        die($e->getMessage());
                    }
                });
            } else {
                $process = false;
            }
        }

        return $count . ' Items DOIs synced!';
    }

    /**
     * Call the DOI API and get the information for the doi codes that haven't been processed yet
     * @param object $bar Instance of Symfony\Component\Console\Helper\ProgressBar used by console to display task progress
     * @param bool $resolveDois Weather to crawl further the urls return by the DOI API
     * @return type
     */
    public static function crawlDoiApi($output = null, $resolveDois = false)
    {
        $baseQuery = ItemIndexDataModel::select('item_doi')
            ->whereNull('doi_api_data')
            ->whereNotNull('item_doi')
            ->where('item_doi', '<>', '');

        $total = $baseQuery->count();

        if (is_object($output) && get_class($output) == 'Illuminate\Console\OutputStyle') {
            $bar = $output->createProgressBar($total);
            $bar->start();
            $hasProgressBar = true;
        } else {
            $hasProgressBar = false;
        }

        $startTime = time();
        $process = true;
        $count = 0;
        $return = '';
        $totalPerQuery = 100;
        $chunkSize = 10;

        while ($process) {

            $items = $baseQuery->limit($totalPerQuery)->get();

            if (count($items)) {

                $items->chunk($chunkSize)->each(function ($itemsChunk) use (&$count, &$return, &$bar, &$hasProgressBar, $resolveDois) {

                    $uris = [];
                    foreach ($itemsChunk as $item) {
                        $uris[$item->item_doi] = 'https://doi.org/api/handles/' . $item->item_doi;
                    }

                    // array of data returned by the api crawl for the set of URLs given
                    $doiApiUrisData = Crawler::crawlUrls($uris);

                    // array to store the data for multiple INSERT / UPDATE
                    $insertData = [];

                    // array to store the urls that would be sent again to Crawler::crawlUrls to get the final urls
                    $urlsToResolve = [];

                    foreach ($doiApiUrisData['bodies'] as $doi => $uriData) {

                        // if the crawl for this url worked
                        if (isset($uriData['values'])) {
                            $values = new Collection($uriData['values']);
                            $urlData = $values->where('type', 'URL')->first();

                            $urlsToResolve[$doi] = $urlData['data']['value'];
                            $insertData[$doi]['doi_api_data'] = $uriData;
                            $insertData[$doi]['doi_api_item_original_url'] = $urlData['data']['value'];
                        } else {
                            $insertData[$doi]['doi_api_data'] = $uriData;
                            $insertData[$doi]['doi_api_item_original_url'] = null;
                            $insertData[$doi]['item_original_url'] = null;
                        }
                    }

                    if ($resolveDois) {
                        $originalUrls = Crawler::crawlUrls($urlsToResolve, true)['uris'];

                        foreach ($insertData as $doi => $doiData) {
                            if (isset($originalUrls[$doi])) {
                                $insertData[$doi]['item_original_url'] = $originalUrls[$doi];
                            } else {
                                $insertData[$doi]['item_original_url'] = null;
                            }
                        }
                    }


                    $insertString = '';
                    $values = [];

                    foreach ($insertData as $doi => $insertItem) {

                        if (!empty($insertItem['doi_api_item_original_url'])) {
                            $insertItem['doi_api_item_original_url_domain'] = preg_replace('#/.*$#', '', str_replace(['https://', 'http://'], '', $insertItem['doi_api_item_original_url']));
                        } else {
                            $insertItem['doi_api_item_original_url_domain'] = null;
                        }

                        $insertString .= '(?, ?, ?, ?, ?), ';
                        $values[] = $doi;
                        $values[] = json_encode($insertItem['doi_api_data']);
                        $values[] = $insertItem['doi_api_item_original_url'];
                        $values[] = $insertItem['doi_api_item_original_url_domain'];

                        if ($resolveDois) {
                            $values[] = $insertItem['item_original_url'];
                        } else {
                            $values[] = null;
                        }
                    }

                    $insertString = rtrim($insertString, ", ");

                    try {
                        \DB::insert('INSERT INTO nextico_structure_items_index_data (`item_doi`, `doi_api_data`, `doi_api_item_original_url`, `doi_api_item_original_url_domain`, `item_original_url`) '
                            . 'VALUES ' . $insertString . ' '
                            . 'ON DUPLICATE KEY UPDATE '
                            . '`doi_api_data` = VALUES(`doi_api_data`), '
                            . '`doi_api_item_original_url` = VALUES(`doi_api_item_original_url`), '
                            . '`doi_api_item_original_url_domain` = VALUES(`doi_api_item_original_url_domain`), '
                            . '`item_original_url` = VALUES(`item_original_url`)', $values);

                        $count += count($insertData);

                        $bar->advance(count($insertData));
                    } catch (\Exception $e) {
                        die($e->getMessage());
                    }
                });
            } else {
                $process = false;
            }

            //break;
        }

        $endTime = time();

        return $count . ' API DOIs crawled in ' . ($endTime - $startTime) . 's!';
    }


    /**
     * Call the doi.org api and resolve each DOI code to their URL
     * @return type
     */
    public static function testUrl()
    {

        // Crawler::crawlUrls('https://doi.org/api/handles/10.1111/imre.12027');
        // Crawler::crawlUrls('https://linkinghub.elsevier.com/retrieve/pii/S2213224417301499', false);
        // Crawler::crawlUrls('https://linkinghub.elsevier.com//retrieve/articleSelectSinglePerm?Redirect=https%3A%2F%2Fwww.sciencedirect.com%2Fscience%2Farticle%2Fpii%2FS2213224417301499%3Fvia%253Dihub&amp;key=711f2fa5c36e6b9a60dd64fb8e3f659b1018044c', false);
        // Crawler::crawlUrls('https://doi.org/10.1111/j.1747-7379.2002.tb00086.x');
        //$res = Crawler::crawlUrls('https://www.cambridge.org/core/product/identifier/S0003055417000156/type/journal_article', true);

        return 'URL Tested';
    }

    public static function getCrawlersItems($layer_1 = false, $fromLastCrawl = false) 
    {
        // DB::connection()->enableQueryLog();

        $cacheKey = 'crawlers_stats_' . intval($layer_1) . '_' . intval($fromLastCrawl);

        $items = Cache::rememberForever($cacheKey, function() use($layer_1, $fromLastCrawl) {
            $query = Db::table('nextico_crawler_crawlers AS ncc')
                ->join('nextico_structure_items AS nsi', 'ncc.id', '=', 'nsi.crawler_id')
                ->select('nsi.crawler_id', DB::raw('count(nsi.id) AS cnt'))
                ->where('nsi.crawler_id', '>', 0)
                ->groupBy('nsi.crawler_id');

            if($layer_1) {
                $query->where('nsi.layer_1', 1);
            }
            if($fromLastCrawl) {
                $query->whereRaw('DATE(nsi.created_at) >= DATE(ncc.last_crawled_at)');
            }
            $items = $query->get()->pluck('cnt', 'crawler_id');

            return $items;
        });

        // $queries = DB::getQueryLog();

        return $items;
    }

    public static function getTotalCrawlerItems($value, $column, $record) 
    {
        if(self::$totalCrawlersItems === null) {
            self::$totalCrawlersItems = self::getCrawlersItems(false, false);
        }
        return array_get(self::$totalCrawlersItems, $record->id, 0);
    }

    public static function getTotalCrawlerLayerOneItems($value, $column, $record) 
    {
        if(self::$totalCrawlersLayerOneItems === null) {
            self::$totalCrawlersLayerOneItems = self::getCrawlersItems(true, false);
        }
        return array_get(self::$totalCrawlersLayerOneItems, $record->id, 0);
    }

    public static function getLastRunCrawlerItems($value, $column, $record) 
    {
        if(self::$lastRunCrawlersItems === null) {
            self::$lastRunCrawlersItems = self::getCrawlersItems(false, true);
        }
        return array_get(self::$lastRunCrawlersItems, $record->id, 0);
    }

    public static function getLastRunCrawlerLayerOneItems($value, $column, $record) 
    {
        if(self::$lastRunCrawlersLayerOneItems === null) {
            self::$lastRunCrawlersLayerOneItems = self::getCrawlersItems(true, true);
        }
        return array_get(self::$lastRunCrawlersLayerOneItems, $record->id, 0);
    }
}
