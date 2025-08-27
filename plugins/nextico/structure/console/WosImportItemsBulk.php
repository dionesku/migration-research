<?php

namespace Nextico\Structure\Console;

use Illuminate\Support\Facades\DB;
use Config;
use Illuminate\Console\Command;
use Nextico\Crawler\Classes\WOSItemParserGeneric;
use Nextico\Structure\Models\Journal as JournalModel;
use Nextico\Structure\Models\Entity as EntityModel;
use Nextico\Structure\Classes\Import as ImportClass;
use Symfony\Component\Console\Input\InputOption;




class WosImportItemsBulk extends Command
{

    /**
     * Parse WoS buffer table and update the doctypes  
     * run it like this: php artisan eurlib-import-items-bulk
     * or: php artisan eurlib-import-items-bulk -l 500 to limit the process to 500 items 
     * data is imported in nextico_structure_items 
     * 
     * @var string The console command name.
     */
    protected $name = 'wos-import-items-bulk';

    /**
     * @var string The console command description.
     */
    protected $description = 'Parse and update EUR Lib items doctype';

    public $wosItemParserGeneric;

    /**
     * Get the console command options.
     * @return array
     */
    protected function getOptions()
    {
        return [
            ['skip', '-s', InputOption::VALUE_OPTIONAL, 'Skip this number of items. Default: 0', 0],
            ['limit', '-l', InputOption::VALUE_OPTIONAL, 'Limit the number of import to sync. Default: All', null],
            ['operationId', '-o', InputOption::VALUE_OPTIONAL, 'Select only a particular operation to perform. Default: All', null],
            ['chunkSize', '-c', InputOption::VALUE_OPTIONAL, 'Select the chunksize of the operations. Default: 100', 100],
            ['fromUpdatedAt', '-f', InputOption::VALUE_OPTIONAL, 'Select the min updated_at date to process. Format "yyyy-mm-dd HH:ii:ss". Default: null', null],
        ];
    }

    /**
     * Execute the console command.
     * @return void
     */
    public function handle()
    {
        $skip = $this->option('skip') ? intval($this->option('skip')) : 0;
        $limit = $this->option('limit') ?? null;
        $operationId = $this->option('operationId') ?? null;
        $chunkSize = $this->option('chunkSize') ?? 100;
        $fromUpdatedAt = $this->option('fromUpdatedAt') ?? null;

        $this->wosItemParserGeneric = new WOSItemParserGeneric();

        $operations = [
            /**
             find items in nextico_structure_items that have the same DOI as as items in nextico_crawler_wos_items but have the wos_id empty 
             and update the wos_id, so we skip inserting new items for these wos_ids 
             */

            50 => 'updateWosIdByDoi',
            1 => 'populatePublisherNames',
            2 => 'populateParentTitles',
            3 => 'populateAuthorsAsEntities',
            4 => 'populateKeywords',
            5 => 'populatePublishersAsEntities',
            6 => 'populateJournalsAsItems',
            10 => 'insertBulkItems',

            // 20 => 'deleteWosDoiDuplicates',
            // 21 => 'deleteOlderDoiDuplicates',
            // 22 => 'deleteOrphanEntityItemAssociations',

            30 => 'associateAuthorsToItems',
            40 => 'updateMissingWosDois',
            41 => 'updateMissingDoisInES',
        ];

        if (isset($operations[$operationId])) {
            $operationMethod = $operations[$operationId];
            call_user_func([$this, $operationMethod], $chunkSize, $limit, $skip, $fromUpdatedAt);
        } else {
            foreach ($operations as $operationId => $operationMethod) {
                call_user_func([$this, $operationMethod], $chunkSize, $limit, $skip, $fromUpdatedAt);
                $this->info(" ");
            }
        }

        if (empty($operationId)) {
            sleep(3);

            if (empty($fromUpdatedAt)) {
                $fromUpdatedAt = date('Y-m-d 00:00:00');
            }
            $this->call('sync-items-from-db', ['--sourceType' => 6, '--fromUpdatedAt' => $fromUpdatedAt]);
        }
    }

    /**
     * Extract the name of the item publisher from xml 
     */
    public static function getXmlItemPublisherInfo($xml, $field = null)
    {
        // get the publisher info 
        $publisherInfo['publisher_name'] = (string) $xml->static_data->summary->publishers->publisher->names->name->display_name;
        $fullAddress = (string) $xml->static_data->summary->publishers->publisher->address_spec->full_address;
        $fullAddressArray = explode(',', $fullAddress);
        $publisherCountry = trim(array_pop($fullAddressArray));
        $publisherInfo['publisher_country'] = $publisherCountry;
        $publisherInfo['publisher_city'] = (string) $xml->static_data->summary->publishers->publisher->address_spec->city;

        if (isset($publisherInfo[$field])) {
            return $publisherInfo[$field];
        }
        return $publisherInfo;
    }

    /**
     * Extract the authors from xml and insert them in structure_entity table with the WoS entity ID 
     */
    public static function getXmlAuthorsInfo($xml)
    {
        // get the authors info 
        $authors = [];
        foreach ($xml->static_data->summary->names->name as $authorData) {
            $authors[] = [
                'first_name' => (string) $authorData->first_name,
                'last_name' => (string) $authorData->last_name,
                'wos_entity_id' => intval($authorData['daisng_id']),
                'entity_role' => intval($authorData['seq_no']) == 1 ? 1 : 2,
            ];
        }
        return $authors;
    }

    /**
     * Extract the title of the parent item from xml 
     */
    public static function getXmlItemParentTitle($xml)
    {
        $parentTitle = null;
        $titles = $xml->static_data->summary->titles->title;
        foreach ($titles as $title) {
            $titleType = (string) $title['type'];
            if ($titleType == 'source') {
                $parentTitle = (string) $title;
            }
        }
        return $parentTitle;
    }

    /**
     * Go through all the WoS items and extract the parent elements for journal articles 
     * then update the eurlib_items.parent_title with these 
     */
    public function populateAuthorsAsEntities($chunkSize = 100, $limit = null, $skip = 0, $fromUpdatedAt = null)
    {

        $baseQuery = DB::table('nextico_crawler_wos_items AS nsei')
            ->select('wos_id')
            ->where('nsei.type', 2)
            ->orderBy('nsei.id');

        if ($fromUpdatedAt) {
            $baseQuery = $baseQuery->where('nsei.updated_at', '>=', $fromUpdatedAt);
        }

        $total = $baseQuery->count() - $skip;

        if ($skip) {
            $baseQuery->skip($skip)->take($total);
        }

        $authorsTotal = 0;

        if ($limit > 0) {
            $total = min($limit, $total);
        }

        $this->info(" Started inserting authors as entities ");

        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");
        $bar->start($total);

        $baseQuery->chunk($chunkSize, function ($items) use (&$count, &$bar, $total, &$authorsTotal) {

            $insertString = '';
            $values = [];

            $wosIds = $items->pluck('wos_id')->toArray();

            if (empty($wosIds)) {
                return;
            }

            $wosItems = DB::table('nextico_crawler_wos_items AS nsei')
                ->select('nsei.wos_id', 'nsei.raw_json', 'nsei.raw_xml')
                ->whereIn('nsei.wos_id', $wosIds)
                ->get()
                ->toArray();

            foreach ($wosItems as $item) {

                $wosItemData = $this->parseItem($item);
                $authors = array_get($wosItemData, 'authors', []);

                foreach ($authors as $author) {

                    $insertString .= '(?, ?, ?, ?, ?, ?), ';

                    $values[] = $author['type']; // 1 = person, 2 = organisation
                    $values[] = $author['wos_entity_id'];
                    $values[] = $author['first_name'];
                    $values[] = $author['last_name'];
                    $values[] = date('Y-m-d H:i:s');
                    $values[] = date('Y-m-d H:i:s');

                    $authorsTotal++;
                }

                $bar->advance();
            }

            $insertString = rtrim($insertString, ", ");

            try {

                $query = 'INSERT INTO nextico_structure_entities (`type`, `wos_entity_id`, `first_name`, `last_name`, `created_at`, `updated_at`) VALUES ' . $insertString . ' ON DUPLICATE KEY UPDATE `wos_entity_id`=VALUES(`wos_entity_id`), `updated_at`=VALUES(`updated_at`)';

                // dd($query, $values); 

                DB::insert($query, $values);

                $count += count($items);

            } catch (\Exception $e) {
                die($e->getMessage());
            }
        });

        $bar->finish();

        return $this->info(" Finished inserting authors as entities. Processed $authorsTotal authors. ");
    }

    /**
     * Go through all the WoS items and extract the parent elements for journal articles 
     * then update the eurlib_items.parent_title with these 
     */
    public function populateKeywords($chunkSize = 100, $limit = null, $skip = 0, $fromUpdatedAt = null)
    {

        $baseQuery = DB::table('nextico_crawler_wos_items AS nsei')
            ->leftJoin('nextico_structure_items AS nsi', 'nsei.wos_id', '=', 'nsi.wos_id')
            ->select('nsei.raw_json', 'nsei.raw_xml')
            ->where('nsei.type', 2)
            // ->whereNull('nsi.id')
            ->orderBy('nsei.id');

        if ($fromUpdatedAt) {
            $baseQuery = $baseQuery->where('nsei.updated_at', '>=', $fromUpdatedAt);
        }

        $total = $baseQuery->count() - $skip;

        if ($skip) {
            $baseQuery->skip($skip)->take($total);
        }

        $keywordsTotal = 0;

        if ($limit > 0) {
            $total = min($limit, $total);
        }

        $this->info(" Started inserting keywords ");

        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");
        $bar->start($total);

        $baseQuery->chunk($chunkSize, function ($items) use (&$count, &$bar, $total, &$keywordsTotal) {

            $insertString = '';
            $values = [];

            foreach ($items as $item) {

                $wosItemData = $this->parseItem($item);
                $keywords = explode(',', array_get($wosItemData, 'keywords', ''));

                foreach ($keywords as $keyword) {
                    $kwd = trim(mb_strtolower((string) $keyword));
                    if (!empty($kwd) && strlen($kwd) < 40) {
                        $insertString .= '(?, ?, ?, ?), ';
                        $values[] = mb_strtolower((string) $keyword);
                        $values[] = 6; // source_type
                        $values[] = date('Y-m-d H:i:s');
                        $values[] = date('Y-m-d H:i:s');
                        $keywordsTotal++;
                    }
                }

                $bar->advance();
            }

            $insertString = rtrim($insertString, ", ");
            if (!empty($insertString)) {
                try {
                    DB::insert('INSERT INTO nextico_structure_keywords (`title`, `source_type`, `created_at`, `updated_at`) VALUES ' . $insertString . ' ON DUPLICATE KEY UPDATE `updated_at`=VALUES(`updated_at`), `source_type`=VALUES(`source_type`)', $values);
                    $count += count($items);
                } catch (\Exception $e) {
                    die($e->getMessage());
                }
            }


            if ($total && $count >= $total) {
                return false;
            }
        });

        $bar->finish();

        return $this->info(" Finished inserting keywords. Processed $keywordsTotal keywords. ");
    }

    /**
     find items in nextico_structure_items that have the same DOI as as items in nextico_crawler_wos_items but have the wos_id empty 
        and update the wos_id, so we skip inserting new items for these wos_ids 
        */
    public function updateWosIdByDoi()
    {
        $this->info(" Started updating WosIDs by DOIs! ");

        $query = 'UPDATE nextico_crawler_wos_items nsei   
                JOIN nextico_structure_items nsi ON nsei.doi = nsi.doi 
                SET nsi.wos_id = nsei.wos_id 
                WHERE nsei.doi IS NOT NULL AND nsei.doi <> "" AND (nsi.wos_id IS NULL OR nsi.wos_id = "") ';

        try {
            $affected = DB::update($query);
        } catch (\Exception $e) {
            die($e->getMessage());
        }

        return $this->info(" Finished updating WosIDs by DOIs! " . $affected . " Items updated! ");
    }

    /**
     * Go through all the WoS items and extract the publisher names for journal articles from raw_json 
     * then update the publisher_name in nextico_crawler_wos_items 
     */
    public function populatePublisherNames($chunkSize = 100, $limit = null, $skip = 0, $fromUpdatedAt = null)
    {

        // get the WOS items that don't have corresponding items in nextico_structure_items 
        $baseQuery = DB::table('nextico_crawler_wos_items AS nsei')
            ->leftJoin('nextico_structure_items AS nsi', 'nsei.wos_id', '=', 'nsi.wos_id')
            ->select('nsei.raw_json', 'nsei.raw_xml')
            ->where('nsei.type', 2)
            // ->whereNull('nsi.id')
            ->orderBy('nsei.id');

        if ($fromUpdatedAt) {
            $baseQuery = $baseQuery->where('nsei.updated_at', '>=', $fromUpdatedAt);
        }

        $total = $baseQuery->count() - $skip;

        if ($skip) {
            $baseQuery->skip($skip)->take($total);
        }

        if ($limit > 0) {
            $total = min($limit, $total);
        }

        $this->info(" Started populating publisher names ");

        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");
        $bar->start($total);



        $baseQuery->chunk($chunkSize, function ($items) use (&$count, &$bar, $total) {

            $insertString = '';
            $values = [];

            foreach ($items as $item) {
                $wosItemData = $this->parseItem($item);

                $insertString .= '(?, ?), ';

                $wosId = array_get($wosItemData, 'wos_id');
                $publisherName = array_get($wosItemData, 'publisher_name');

                $values[] = $wosId;
                $values[] = $publisherName;

                $bar->advance();
            }

            $insertString = rtrim($insertString, ", ");

            try {
                DB::insert('INSERT INTO nextico_crawler_wos_items (`wos_id`, `publisher_name`) VALUES ' . $insertString . ' ON DUPLICATE KEY UPDATE `publisher_name`=VALUES(`publisher_name`)', $values);
                $count += count($items);
            } catch (\Exception $e) {
                die($e->getMessage());
            }

            if ($total && $count >= $total) {
                return false;
            }
        });

        $bar->finish();

        return $this->info(" Finished populating publisher names ");
    }

    /**
     * Go through all the distinct publisher names from Eurlib items 
     * and generate publisher (organisation) entities from them  
     */
    public function populatePublishersAsEntities($chunkSize = 100, $limit = null, $skip = 0, $fromUpdatedAt = null)
    {

        // "SET GLOBAL sql_mode=(SELECT REPLACE(@@sql_mode,'ONLY_FULL_GROUP_BY',''))";

        $baseQuery = DB::table('nextico_crawler_wos_items AS nsei')
            ->leftJoin('nextico_structure_items AS nsi', 'nsei.wos_id', '=', 'nsi.wos_id')
            ->select('nsei.publisher_name', 'nsei.raw_json', 'nsei.raw_xml', 'nsei.wos_id')
            ->groupBy('nsei.publisher_name')
            ->where('nsei.type', 2)
            // ->whereNull('nsi.id')
            ->orderBy('nsei.id');

        if ($fromUpdatedAt) {
            $baseQuery = $baseQuery->where('nsei.updated_at', '>=', $fromUpdatedAt);
        }

        $count = 0;
        $total = count($baseQuery->get()) - $skip;

        if ($skip) {
            $baseQuery->skip($skip)->take($total);
        }

        $publishersTotal = 0;

        if ($limit > 0) {
            $total = min($limit, $total);
        }

        $this->info(" Started inserting publisher entitites ");

        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");
        $bar->start($total);

        $baseQuery->chunk($chunkSize, function ($items) use (&$count, &$bar, $total, &$publishersTotal) {

            $existingEntities = [];
            $insertEntities = [];
            $searchPublisherNames = [];

            foreach ($items as $item) {

                $wosItemData = $this->parseItem($item);

                $wosId = array_get($wosItemData, 'wos_id');
                $publisherName = mb_strtoupper($wosItemData['publisher_name']);
                $publisherCity = mb_strtoupper($wosItemData['publisher_city']);
                $publisherCountry = mb_strtoupper($wosItemData['publisher_country']);

                $searchPublisherName = mb_strtoupper($publisherName);
                $searchPublisherNames[] = $searchPublisherName;

                $entityData = [
                    'type' => 2,
                    'organisation_name' => $publisherName,
                    'city' => $publisherCity,
                    'country' => $publisherCountry,
                    'source_type' => 6,
                    'source_entity_id' => $wosId,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ];

                $insertEntities[$publisherName] = $entityData;

                $publishersTotal++;
                $bar->advance();
            }

            if (!empty($insertEntities)) {
                $existingEntities = EntityModel::where('type', 2)
                    ->where('source_type', 6)
                    ->whereIn('organisation_name', $searchPublisherNames)
                    ->get()
                    ->toArray();

                foreach ($existingEntities as $k => $existingEntity) {
                    $publisherName = mb_strtoupper($existingEntity['organisation_name']);
                    if (array_get($insertEntities, $publisherName)) {
                        $existingEntities[$k] = array_merge($existingEntity, $insertEntities[$publisherName]);
                        unset($insertEntities[$publisherName]);
                    }
                }
            }

            foreach ([$existingEntities, $insertEntities] as $entitiesArray) {

                if (!empty($entitiesArray)) {
                    $entitiesArray = array_values($entitiesArray);

                    $sqlFields = '`' . implode('`, `', array_keys($entitiesArray[0])) . '`';
                    $insertStringArray = [];
                    $values = [];

                    foreach ($entitiesArray as $e) {
                        $insertStringArray[] = '(' . implode(', ', array_fill(0, count($e), '?')) . ')';
                        $values = array_merge($values, array_values($e));
                    }

                    $insertString = implode(', ', $insertStringArray);

                    try {
                        DB::insert('INSERT INTO nextico_structure_entities (' . $sqlFields . ') VALUES ' . $insertString . ' ON DUPLICATE KEY UPDATE `city`=VALUES(`city`),`country`=VALUES(`country`), `source_type`=VALUES(`source_type`), `source_entity_id`=VALUES(`source_entity_id`), `updated_at`=VALUES(`updated_at`) ', $values);
                    } catch (\Exception $e) {
                        die($e->getMessage());
                    }
                }
            }

            if ($total && $count >= $total) {
                return false;
            }
        });

        $bar->finish();

        return $this->info(" Finished inserting publisher entities. Processed $publishersTotal publishers. ");
    }

    /**
     * Go through all the WoS items and extract the parent elements for journal articles 
     * then update the eurlib_items.parent_title with these 
     */
    public function populateParentTitles($chunkSize = 100, $limit = null, $skip = 0, $fromUpdatedAt = null)
    {

        $baseQuery = DB::table('nextico_crawler_wos_items AS nsei')
            ->leftJoin('nextico_structure_items AS nsi', 'nsei.wos_id', '=', 'nsi.wos_id')
            ->select('nsei.raw_json', 'nsei.raw_xml')
            ->where('nsei.type', 2)
            // ->whereNull('nsi.id')
            ->orderBy('nsei.id');

        if ($fromUpdatedAt) {
            $baseQuery = $baseQuery->where('nsei.updated_at', '>=', $fromUpdatedAt);
        }

        $count = 0;

        $total = $baseQuery->count() - $skip;

        if ($skip) {
            $baseQuery = $baseQuery->skip($skip)->take($total);
        }

        if ($limit > 0) {
            $total = min($limit, $total);
        }

        $this->info(" Started populating parent titles ");

        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");
        $bar->start($total);



        $baseQuery->chunk($chunkSize, function ($items) use (&$count, &$bar, $total) {

            $insertString = '';
            $values = [];

            foreach ($items as $item) {

                $wosItemData = $this->parseItem($item);

                $insertString .= '(?, ?), ';

                $wosId = array_get($wosItemData, 'wos_id');
                $parentTitle = array_get($wosItemData, 'parent_title');

                $values[] = $wosId;
                $values[] = $parentTitle;

                $bar->advance();
            }

            $insertString = rtrim($insertString, ", ");

            try {
                DB::insert('INSERT INTO nextico_crawler_wos_items (`wos_id`, `parent_title`) VALUES ' . $insertString . ' ON DUPLICATE KEY UPDATE `parent_title`=VALUES(`parent_title`)', $values);
                $count += count($items);
            } catch (\Exception $e) {
                die($e->getMessage());
            }

            if ($total && $count >= $total) {
                return false;
            }
        });

        $bar->finish();

        return $this->info(" Finished populating parent titles ");
    }

    /**
     * Go through all the distinct parent titles from Eurlib items where type is 2
     * and generate an items of type 1 (journal) as parent for the items to be inserted in bulk
     */
    public function populateJournalsAsItems($chunkSize = 200, $limit = null, $skip = 0, $fromUpdatedAt = null)
    {

        //DB::connection()->enableQueryLog();

        $baseQuery = DB::table('nextico_crawler_wos_items AS nsei')
            ->leftJoin('nextico_structure_items AS nsi', 'nsei.wos_id', '=', 'nsi.wos_id')
            ->select('nsei.id', 'nsei.parent_title', 'nsei.raw_json', 'nsei.raw_xml')
            ->groupBy('nsei.parent_title')
            ->where('nsei.type', 2)
            // ->whereNull('nsi.id')
            ->orderBy('nsei.id');

        if ($fromUpdatedAt) {
            $baseQuery = $baseQuery->where('nsei.updated_at', '>=', $fromUpdatedAt);
        }

        $total = count($baseQuery->get()) - $skip;

        if ($skip) {
            $baseQuery->skip($skip)->take($total);
        }

        $processedTotal = 0;

        if ($limit > 0) {
            $total = min($limit, $total);
        }

        $this->info(" Started inserting journal items ");

        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");
        $bar->start($total);

        $count = 0;

        $baseQuery->chunk($chunkSize, function ($items) use (&$count, &$bar, $total, &$processedTotal) {

            foreach ($items as $item) {

                $wosItemData = $this->parseItem($item);

                $itemData = [
                    'type' => 1,
                    'title' => array_get($wosItemData, 'parent_title'),
                    'source_type' => 6,
                    'issn' => array_get($wosItemData, 'issn'),
                    'eissn' => array_get($wosItemData, 'eissn'),
                ];

                $itemModel = JournalModel::firstOrNew([
                    'title' => $itemData['title'],
                    'source_type' => 6, // WoS import 
                ]);

                // disable the validation rules 
                $itemModel->rules = [];
                $itemModel->fill($itemData)->save();

                $processedTotal++;

                $bar->advance();
            }

            if ($total && $count >= $total) {
                return false;
            }
        });

        $bar->finish();

        // $queries = DB::getQueryLog();
        // dump($queries);

        return $this->info(" Finished inserting journal items. Processed $processedTotal journals. ");
    }

    public function getWosCrawlers()
    {
        $crawlers = DB::table('nextico_crawler_crawlers')
            ->select('id', 'params', 'type')
            ->whereIn('type', ['WOSJournalArticlesByISSNCrawler', 'WOSJournalArticlesByQueryCrawler'])
            ->get()
            ->keyBy('id');


        $crawlers = $crawlers->map(function ($crawler) {
            $params = json_decode($crawler->params, true);
            $type = $crawler->type;
            $forceLayer1 = array_get($params, $type . '.force_layer_1', 0);
            return $forceLayer1;
        });

        return $crawlers->toArray();
    }

    public function insertBulkItems($chunkSize = 100, $limit = null, $skip = 0, $fromUpdatedAt = null)
    {
        $count = 0;

        $crawlers = $this->getWosCrawlers();

        $this->info(" Started bulk importing WOS items ");

        //DB::enableQueryLog();

        $baseQuery = DB::table('nextico_crawler_wos_items AS nsei')
            ->select('nsei.wos_id', 'nsei.raw_json', 'nsei.raw_xml', 'nsei.original_type', 'nsei.type', 'nsei.crawler_ids')
            ->whereIn('nsei.type', [2])
            ->orderBy('nsei.id');

        if ($fromUpdatedAt) {
            $baseQuery = $baseQuery->where('nsei.updated_at', '>=', $fromUpdatedAt);
        }

        $total = $baseQuery->count() - $skip;

        if ($skip) {
            $baseQuery = $baseQuery->skip($skip)->take($total);
        }

        if ($limit > 0) {
            $total = min($limit, $total);
        }

        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");
        $bar->start($total);

        $languages = array_flip(Config::get('nextico.structure::language_codes'));

        // get the publishers 
        $publishers = EntityModel::where('type', 2)
            ->where('source_type', 6)
            ->get()->pluck('id', 'organisation_name');

        // get the parents 
        $parentsData = JournalModel::where('source_type', 6)->select('title', 'id')
            ->get()->pluck('id', 'title');

        $parents = [];
        foreach ($parentsData as $k => $v) {
            $k = mb_strtoupper($k);
            $parents[$k] = $v;
        }

        $allWosIds = [];

        // the nextico_structure_items fields that we will insert
        $tableFields = [
            'id',
            'parent_id',
            'type',
            'book_type',
            'title',
            'original_title',
            'subtitle',
            'original_subtitle',
            'abstract',
            'original_abstract',
            'journal_id',
            'issue',
            'volume',
            'page_numbers',
            'publisher_id',
            'year',
            'end_year',
            'authors_affilitations',
            'doi',
            'issn',
            'eissn',
            'isbn',
            'eisbn',
            'lccn',
            'oclc',
            'url',
            'access_type',
            'language',
            'online_publication_date',
            'table_of_contents',
            'edition',
            'total_number_of_pages',
            'location',
            'parent_entity',
            'project_acronym',
            'project_id',
            'funding_organisation_id',
            'dataset_id',
            'organisation_id',
            'frequency',
            'status',
            'created_at',
            'updated_at',
            'scopus_type',
            'scopus_subtype',
            'unpaywall_genre',
            'scopus_id',
            'imported_data',
            'source_item_id',
            'scopus_pii',
            'crawler_id',
            'source_type',
            'created_ip',
            'updated_ip',
            'html_crawler_id',
            'item_number',
            'meta_data',
            'manual_submission',
            'citations_count',
            'wos_id',
            'deleted_at',
            'wos_citations_count',
            'wos_citations_last_updated',
            'layer_1',
            'recovered_item',
        ];

        $sqlFields = '`' . implode('`, `', $tableFields) . '`';

        for ($round = 0; $round < ceil($total / $chunkSize); $round++) {
            $query = (clone $baseQuery)->limit($chunkSize)
                ->skip($skip + $round * $chunkSize);

            // $sql = $query->toSql();
            // dump($sql); 

            $items = $query->get();

            if (empty($items)) {
                break;
            }

            // store one ? placeholder for each piece of info we add 
            $insertString = '';
            $insertStringArray = [];
            $values = [];

            // store data for Item Import Log table 
            $logInsertString = '';
            $logInsertStringArray = [];
            $logValues = [];

            foreach ($items as $item) {
                $wosItemData = $this->parseItem($item);

                // skip items that ar not of these types; 
                // it's faster to select them and then skip, than to filter them from the mysql select 
                if (empty($wosItemData) || array_get($wosItemData, 'type') != 2) {
                    continue;
                }

                $allWosIds[] = $wosItemData['wos_id'];

                // get the last crawler id
                $crawlerId = null;
                if (!empty($item->crawler_ids)) {
                    $crawlerIds = json_decode($item->crawler_ids, true);

                    // find if any of the crawlers that fetched this item is set to force layer 1
                    $crawlersForceLayer1Count = collect(array_intersect_key($crawlers, array_flip($crawlerIds)))->filter(function ($forceLayer1) {
                        return $forceLayer1;
                    })->count();

                    if ($crawlersForceLayer1Count > 0) {
                        $wosItemData['manual_submission'] = 1;
                        $wosItemData['layer_1'] = 1;
                    } else {
                        $wosItemData['manual_submission'] = 0;
                        $wosItemData['layer_1'] = 0;
                    }

                    $crawlerId = array_pop($crawlerIds);
                }



                // array of corresponding item data to match the placeholders  
                $itemData = $wosItemData;

                $itemData['crawler_id'] = $crawlerId;
                $itemData['source_type'] = 6;

                // $itemData['parent_id'] = $parents[mb_strtoupper($itemData['parent_title'])];

                // get the publisher info 
                $itemData['publisher_id'] = $publishers[mb_strtoupper($itemData['publisher_name'])];

                $itemData['created_at'] = $itemData['updated_at'] = date('Y-m-d H:i:s');

                $insertItemData = [];

                // make sure that we have a value for each field
                foreach ($tableFields as $field) {
                    $insertItemData[$field] = array_get($itemData, $field, null);
                }

                $insertStringArray[] = '(' . implode(', ', array_fill(0, count($insertItemData), '?')) . ')';
                $values = array_merge($values, array_values($insertItemData));

                $itemLogData = [
                    'source' => 'wos_crawler_' . $crawlerId,
                    'title' => $insertItemData['title'],
                    'doi' => $insertItemData['doi'],
                    'wos_id' => $insertItemData['wos_id'],
                    'created_at' => $insertItemData['created_at'],
                    'updated_at' => $insertItemData['updated_at'],
                ];

                $logInsertStringArray[] = '(' . implode(', ', array_fill(0, count($itemLogData), '?')) . ')';
                $logSqlFields = '`' . implode('`, `', array_keys($itemLogData)) . '`';
                $logValues = array_merge($logValues, array_values($itemLogData));

                $bar->advance();
                $count++;
            }

            $insertString = implode(', ', $insertStringArray);
            $logInsertString = implode(', ', $logInsertStringArray);

            DB::beginTransaction();

            try {

                $query = 'INSERT INTO nextico_structure_items (' . $sqlFields . ') VALUES ' . $insertString . ' 
                    ON DUPLICATE KEY UPDATE 
                        `parent_id`= IF(VALUES(`parent_id`) IS NOT NULL, VALUES(`parent_id`), `parent_id`), 
                        `type`= IF(VALUES(`type`) IS NOT NULL, VALUES(`type`), `type`), 
                        `book_type`= IF(VALUES(`book_type`) IS NOT NULL, VALUES(`book_type`), `book_type`), 
                        `title`= IF(VALUES(`title`) IS NOT NULL, VALUES(`title`), `title`), 
                        `original_title`= IF(VALUES(`original_title`) IS NOT NULL, VALUES(`original_title`), `original_title`), 
                        `subtitle`= IF(VALUES(`subtitle`) IS NOT NULL, VALUES(`subtitle`), `subtitle`), 
                        `original_subtitle`= IF(VALUES(`original_subtitle`) IS NOT NULL, VALUES(`original_subtitle`), `original_subtitle`), 
                        `abstract`= IF(VALUES(`abstract`) IS NOT NULL, VALUES(`abstract`), `abstract`), 
                        `original_abstract`= IF(VALUES(`original_abstract`) IS NOT NULL, VALUES(`original_abstract`), `original_abstract`), 
                        `journal_id`= IF(VALUES(`journal_id`) IS NOT NULL, VALUES(`journal_id`), `journal_id`), 
                        `issue`= IF(VALUES(`issue`) IS NOT NULL, VALUES(`issue`), `issue`), 
                        `volume`= IF(VALUES(`volume`) IS NOT NULL, VALUES(`volume`), `volume`), 
                        `page_numbers`= IF(VALUES(`page_numbers`) IS NOT NULL, VALUES(`page_numbers`), `page_numbers`), 
                        `publisher_id`= IF(VALUES(`publisher_id`) IS NOT NULL, VALUES(`publisher_id`), `publisher_id`), 
                        `year`= IF(VALUES(`year`) IS NOT NULL, VALUES(`year`), `year`), 
                        `end_year`= IF(VALUES(`end_year`) IS NOT NULL, VALUES(`end_year`), `end_year`), 
                        `authors_affilitations`= IF(VALUES(`authors_affilitations`) IS NOT NULL, VALUES(`authors_affilitations`), `authors_affilitations`), 
                        `doi`= IF(VALUES(`doi`) IS NOT NULL, VALUES(`doi`), `doi`), 
                        `issn`= IF(VALUES(`issn`) IS NOT NULL, VALUES(`issn`), `issn`), 
                        `eissn`= IF(VALUES(`eissn`) IS NOT NULL, VALUES(`eissn`), `eissn`), 
                        `isbn`= IF(VALUES(`isbn`) IS NOT NULL, VALUES(`isbn`), `isbn`), 
                        `eisbn`= IF(VALUES(`eisbn`) IS NOT NULL, VALUES(`eisbn`), `eisbn`), 
                        `lccn`= IF(VALUES(`lccn`) IS NOT NULL, VALUES(`lccn`), `lccn`), 
                        `oclc`= IF(VALUES(`oclc`) IS NOT NULL, VALUES(`oclc`), `oclc`), 
                        `url`= IF(VALUES(`url`) IS NOT NULL, VALUES(`url`), `url`), 
                        `access_type`= IF(VALUES(`access_type`) IS NOT NULL, VALUES(`access_type`), `access_type`), 
                        `language`= IF(VALUES(`language`) IS NOT NULL, VALUES(`language`), `language`), 
                        `online_publication_date`= IF(VALUES(`online_publication_date`) IS NOT NULL, VALUES(`online_publication_date`), `online_publication_date`), 
                        `table_of_contents`= IF(VALUES(`table_of_contents`) IS NOT NULL, VALUES(`table_of_contents`), `table_of_contents`), 
                        `edition`= IF(VALUES(`edition`) IS NOT NULL, VALUES(`edition`), `edition`), 
                        `total_number_of_pages`= IF(VALUES(`total_number_of_pages`) IS NOT NULL, VALUES(`total_number_of_pages`), `total_number_of_pages`), 
                        `location`= IF(VALUES(`location`) IS NOT NULL, VALUES(`location`), `location`), 
                        `parent_entity`= IF(VALUES(`parent_entity`) IS NOT NULL, VALUES(`parent_entity`), `parent_entity`), 
                        `project_acronym`= IF(VALUES(`project_acronym`) IS NOT NULL, VALUES(`project_acronym`), `project_acronym`), 
                        `project_id`= IF(VALUES(`project_id`) IS NOT NULL, VALUES(`project_id`), `project_id`), 
                        `funding_organisation_id`= IF(VALUES(`funding_organisation_id`) IS NOT NULL, VALUES(`funding_organisation_id`), `funding_organisation_id`), 
                        `dataset_id`= IF(VALUES(`dataset_id`) IS NOT NULL, VALUES(`dataset_id`), `dataset_id`), 
                        `organisation_id`= IF(VALUES(`organisation_id`) IS NOT NULL, VALUES(`organisation_id`), `organisation_id`), 
                        `frequency`= IF(VALUES(`frequency`) IS NOT NULL, VALUES(`frequency`), `frequency`), 
                        `status`= IF(VALUES(`status`) IS NOT NULL, VALUES(`status`), `status`), 
                        `scopus_type`= IF(VALUES(`scopus_type`) IS NOT NULL, VALUES(`scopus_type`), `scopus_type`), 
                        `scopus_subtype`= IF(VALUES(`scopus_subtype`) IS NOT NULL, VALUES(`scopus_subtype`), `scopus_subtype`), 
                        `unpaywall_genre`= IF(VALUES(`unpaywall_genre`) IS NOT NULL, VALUES(`unpaywall_genre`), `unpaywall_genre`), 
                        `scopus_id`= IF(VALUES(`scopus_id`) IS NOT NULL, VALUES(`scopus_id`), `scopus_id`), 
                        `imported_data`= IF(VALUES(`imported_data`) IS NOT NULL, VALUES(`imported_data`), `imported_data`), 
                        `source_item_id`= IF(VALUES(`source_item_id`) IS NOT NULL, VALUES(`source_item_id`), `source_item_id`), 
                        `crawler_id`= IF(VALUES(`crawler_id`) IS NOT NULL, VALUES(`crawler_id`), `crawler_id`), 
                        `source_type`= IF(VALUES(`source_type`) IS NOT NULL, VALUES(`source_type`), `source_type`), 
                        `created_ip`= IF(VALUES(`created_ip`) IS NOT NULL, VALUES(`created_ip`), `created_ip`), 
                        `updated_ip`= IF(VALUES(`updated_ip`) IS NOT NULL, VALUES(`updated_ip`), `updated_ip`), 
                        `html_crawler_id`= IF(VALUES(`html_crawler_id`) IS NOT NULL, VALUES(`html_crawler_id`), `html_crawler_id`), 
                        `item_number`= IF(VALUES(`item_number`) IS NOT NULL, VALUES(`item_number`), `item_number`), 
                        `meta_data`= IF(VALUES(`meta_data`) IS NOT NULL, VALUES(`meta_data`), `meta_data`), 
                        `manual_submission`= IF(VALUES(`manual_submission`) IS NOT NULL, VALUES(`manual_submission`), `manual_submission`), 
                        `citations_count`= IF(VALUES(`citations_count`) IS NOT NULL, VALUES(`citations_count`), `citations_count`), 
                        `wos_id`= IF(VALUES(`wos_id`) IS NOT NULL, VALUES(`wos_id`), `wos_id`), 
                        `deleted_at`= IF(VALUES(`deleted_at`) IS NOT NULL, VALUES(`deleted_at`), `deleted_at`), 
                        `wos_citations_count`= IF(VALUES(`wos_citations_count`) IS NOT NULL, VALUES(`wos_citations_count`), `wos_citations_count`), 
                        `wos_citations_last_updated`= IF(VALUES(`wos_citations_last_updated`) IS NOT NULL, VALUES(`wos_citations_last_updated`), `wos_citations_last_updated`), 
                        `layer_1`= IF(VALUES(`layer_1`) IS NOT NULL, VALUES(`layer_1`), `layer_1`), 
                        `recovered_item`= IF(VALUES(`recovered_item`) IS NOT NULL, VALUES(`recovered_item`), `recovered_item`), 
                        `updated_at`=VALUES(`updated_at`)';

                // bulk insert items 
                DB::insert($query, $values);

                // bulk insert log data
                DB::insert('INSERT INTO nextico_structure_items_import_log (' . $logSqlFields . ') VALUES ' . $logInsertString, $logValues);

                // map back the recently inserted/updated item ids to the log table
                DB::update('UPDATE nextico_structure_items_import_log nsi_log 
                    JOIN nextico_structure_items nsi ON nsi_log.wos_id = nsi.wos_id 
                    SET nsi_log.item_id = nsi.id 
                    WHERE nsi.updated_at > "' . date('Y-m-d H:i:s', time() - 600) . '" AND (nsi_log.item_id IS NULL OR nsi_log.item_id = 0)');

                DB::commit();

            } catch (\Exception $e) {

                DB::rollback();

                dump($e->getMessage());
            }
        }

        $this->info("UPSERTed these WOS IDs: \n" . json_encode($allWosIds, JSON_PRETTY_PRINT));

        $bar->finish();

        // dd($count, $batches);

        return $this->info(" Finished bulk importing WOS items. Imported $count items! ");
    }

    /**
     * Find previous imported items that have DOIs identical to the ones imported from WoS 
     * and delete the older ones (keep the ones from WoS)
     */
    public function deleteWosDoiDuplicates()
    {

        // nsi_1 : WoS items 
        // nsi_2 : previous items 
        $query = 'DELETE nsi_2.*  
            FROM nextico_structure_items nsi_1 
            JOIN nextico_structure_items nsi_2 ON nsi_1.doi = nsi_2.doi 
            WHERE nsi_1.wos_id IS NOT NULL AND nsi_1.wos_id <> "" AND nsi_2.wos_id IS NULL';

        try {
            $affected = DB::delete($query);
        } catch (\Exception $e) {
            die($e->getMessage());
        }

        return $this->info(" Deleted $affected duplicate DOIs! ");
    }

    /**
     * Find previous duplicate items that have DOIs identical  
     * and delete the older ones 
     */
    public function deleteOlderDoiDuplicates()
    {

        // nsi_1 : newer items 
        // nsi_2 : older items 
        $query = 'DELETE nsi_2.*  
            FROM nextico_structure_items nsi_1 
            JOIN nextico_structure_items nsi_2 ON nsi_1.doi = nsi_2.doi AND nsi_1.id > nsi_2.id 
            WHERE nsi_1.doi IS NOT NULL AND nsi_1.doi <> "";';

        try {
            $affected = DB::delete($query);
        } catch (\Exception $e) {
            die($e->getMessage());
        }

        return $this->info(" Deleted $affected duplicate DOIs! ");
    }

    /**
     * Delete relations from the nextico_structure_items pivot table   
     * that no longer have a related item in the _items table 
     */
    public function deleteOrphanEntityItemAssociations()
    {
        $query = 'DELETE nsei.*  
            FROM nextico_structure_entity_item nsei 
            LEFT JOIN nextico_structure_items nsi ON nsei.item_id = nsi.id 
            WHERE nsi.id IS NULL';

        try {
            $affected = DB::delete($query);
        } catch (\Exception $e) {
            die($e->getMessage());
        }

        return $this->info(" Deleted $affected orphan entity-item relations! ");
    }


    /**
     * Match WoS items to authors and insert the relations in the 
     * nextico_structure_entity_item pivot table 
     * with the corresponding roles 
     */
    public function associateAuthorsToItems($chunkSize = 100, $limit = null, $skip = 0, $fromUpdatedAt = null)
    {
        $this->info(" Started bulk associate WOS authors to items ");

        $count = 0;
        $pivotRelations = 0;


        // iterate over all wos items 
        // select first just the wos_id, which is very fast even when we have very large offset (eg. 110,000)
        // and then select nsei.wos_id, nsei.doi, nsei.raw_json, nsei.raw_xml where wos_id in the list of wos_ids, 
        // which is very fast in this case, becaue the engine doesn't have to scan the whole table
        $baseQuery = DB::table('nextico_crawler_wos_items AS nsei')
            ->select('nsei.id', 'nsei.wos_id')
            ->whereNotNull('nsei.wos_id')
            ->where('nsei.wos_id', '<>', '')
            ->where('nsei.type', 2)
            ->orderBy('nsei.id');

        if ($fromUpdatedAt) {
            $baseQuery = $baseQuery->where('nsei.updated_at', '>=', $fromUpdatedAt);
        }


        $total = $baseQuery->count() - $skip;

        if ($skip) {
            $baseQuery->skip($skip)->take($total);
        }

        if ($limit > 0) {
            $total = min($limit, $total);
        }

        $this->info(" Started inserting authors as entities ");

        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");
        $bar->start($total);

        $baseQuery->chunk($chunkSize, function ($items) use (&$count, &$bar, &$pivotRelations) {

            $wosIds = $items->pluck('wos_id')->toArray();

            if (empty($wosIds)) {
                return;
            }

            $wosItems = DB::table('nextico_crawler_wos_items AS nsei')
                ->select('nsei.wos_id', 'nsei.raw_json', 'nsei.raw_xml')
                ->whereIn('nsei.wos_id', $wosIds)
                ->get()
                ->toArray();

            $items = DB::table('nextico_structure_items')
                ->select('id', 'wos_id')
                ->whereIn('wos_id', $wosIds)
                ->get()
                ->pluck('wos_id', 'id')
                ->toArray();

            // store the entity_ids to be able to query the entities table by the ids array
            $entityIds = [];

            $insertString = '';
            $insertStringArray = [];
            $values = [];

            foreach ($wosItems as $wosItem) {
                $wosItemData = $this->parseItem($wosItem);
                $wosId = $wosItem->wos_id;

                // get all authors from the WoS item 
                $authorsData = array_get($wosItemData, 'authors', []);

                foreach ($authorsData as $a) {

                    $entityIds[] = $a['wos_entity_id'];

                    // store the author role for each item (wos_id) and entity_id, to be able to match them later with the structre_entity_item table
                    $itemsAuthorsData[$wosId][$a['wos_entity_id']] = $a['entity_role'];

                    // store the entity_id to be able to match it later
                    $entityAuthorsData[$a['wos_entity_id']] = $a['wos_entity_id'];
                }

                $entities = DB::table('nextico_structure_entities AS nse')
                    ->select('nse.id', 'nse.wos_entity_id')
                    ->whereIn('nse.wos_entity_id', $entityIds)
                    ->where('nse.type', 1)
                    ->get()
                    ->pluck('id', 'wos_entity_id')
                    ->toArray();

            }

            $entityItems = [];

            foreach ($items as $itemId => $wosId) {
                if (isset($itemsAuthorsData[$wosId])) {
                    foreach ($itemsAuthorsData[$wosId] as $wosEntityId => $entityRole) {
                        if (isset($entities[$wosEntityId])) {
                            $entityItems[] = [
                                'entity_id' => $entities[$wosEntityId],
                                'item_id' => $itemId,
                                'entity_role' => $entityRole,
                            ];

                            $insertStringArray[] = '(?, ?, ?)';
                            $values[] = $entities[$wosEntityId];
                            $values[] = $itemId;
                            $values[] = $entityRole;

                        }

                    }
                }
            }

            $query = 'INSERT INTO nextico_structure_entity_item (`entity_id`, `item_id`, `entity_role`) 
                VALUES ' . implode(', ', $insertStringArray) . ' ON DUPLICATE KEY UPDATE `entity_role`=VALUES(`entity_role`)';

            DB::insert($query, $values);

            $wosIdNumber = count($wosIds);
            $count += $wosIdNumber;
            $pivotRelations += count($entityItems);
            $bar->advance($wosIdNumber);

        });

        $bar->finish();

        return $this->info(" Synced $count WOS items with $pivotRelations relations! ");
    }

    /**
     * Match WoS items to authors and insert the relations in the 
     * nextico_structure_entity_item pivot table 
     * with the corresponding roles 
     */
    public function associateAuthorsToItems_SLOW($chunkSize = 100, $limit = null, $skip = 0, $fromUpdatedAt = null)
    {
        $this->info(" Started bulk sync WOS authors to items ");

        $count = 0;
        $pivotRelations = 0;

        // get only the WoS related items that have no authors data 
        $baseQuery = DB::table('nextico_crawler_wos_items AS nsei')
            ->join('nextico_structure_items AS nsi', 'nsei.wos_id', '=', 'nsi.wos_id')
            ->leftJoin('nextico_structure_entity_item AS nei', 'nsi.id', '=', 'nei.item_id')
            ->select('nsi.id', 'nsi.doi', 'nsi.wos_id', 'nsei.raw_json', 'nsei.raw_xml')
            ->whereNotNull('nsi.wos_id')
            ->where('nsi.wos_id', '<>', '')
            ->where('nsi.type', 2)
            ->whereNull('nei.entity_id')
            ->orderBy('id');

        if ($fromUpdatedAt) {
            $baseQuery = $baseQuery->where('nsei.created_at', '>=', $fromUpdatedAt);
        }

        $total = $baseQuery->count() - $skip;

        if ($skip) {
            $baseQuery = $baseQuery->skip($skip)->take($total);
        }

        if ($limit > 0) {
            $total = min($limit, $total);
        }

        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");
        $bar->start($total);

        for ($round = 0; $round < ceil($total / $chunkSize); $round++) {
            $items = (clone $baseQuery)->limit($chunkSize)
                ->skip($skip + $round * $chunkSize)
                ->get();

            if (empty($items)) {
                break;
            }

            // store one ? placeholder for each piece of info we add 
            $insertString = '';
            $insertStringArray = [];
            $values = [];

            $authors = [];
            $itemsAuthorsData = [];
            $entityAuthorsData = [];

            // extract the authors from WoS data and associate with the items 
            foreach ($items as $item) {

                $wosItemData = $this->parseItem($item);
                $itemId = $item->id;

                $authorsData = array_get($wosItemData, 'authors', []);

                // don't insert associations for items with more than 10 authors listed 
                if (count($authorsData) > 10) {
                    break;
                }

                foreach ($authorsData as $a) {
                    $itemsAuthorsData[$itemId][$a['wos_entity_id']] = $a['entity_role'];
                    $entityAuthorsData[$a['wos_entity_id']] = $a['wos_entity_id'];
                }

                $count++;
                $bar->advance();
            }

            // print_r($itemsAuthorsData); 
            // print_r($entityAuthorsData); 

            // get the actual entity_id from nextico_structure_entities 
            // based on the wos_entity_id values 
            if (!empty($entityAuthorsData)) {

                $authors = DB::table('nextico_structure_entities AS nse')
                    ->select('nse.id', 'nse.wos_entity_id')
                    ->whereIn('nse.wos_entity_id', $entityAuthorsData)
                    ->where('nse.type', 1)
                    ->get()
                    ->pluck('id', 'wos_entity_id')
                    ->toArray();
            }

            if (!empty($authors) && !empty($itemsAuthorsData)) {
                foreach ($itemsAuthorsData as $itemId => $itemAuthors) {
                    foreach ($itemAuthors as $wosEntityId => $entityRole) {
                        if (isset($authors[$wosEntityId])) {

                            $insertStringArray[] = '(?, ?, ?)';

                            // the ID of the author 
                            $values[] = $authors[$wosEntityId];

                            // the ID of the item 
                            $values[] = $itemId;

                            // the author role 
                            $values[] = $entityRole;

                            $pivotRelations++;
                        }
                    }
                }

                $insertString = implode(', ', $insertStringArray);

                try {
                    $query = 'INSERT INTO nextico_structure_entity_item (`entity_id`, `item_id`, `entity_role`) VALUES ' . $insertString . ' ON DUPLICATE KEY UPDATE `entity_role`=VALUES(`entity_role`)';

                    // dd($query, $values); 

                    DB::insert($query, $values);
                } catch (\Exception $e) {
                    die($e->getMessage());
                }
            }
        }

        $bar->finish();

        return $this->info(" Synced $count WOS items with $pivotRelations relations! ");
    }

    /**
     * Update items DOIs from WoS items with DOIs  
     */
    public function updateMissingWosDois()
    {

        $this->info(" Started updating missing DOIs based on WoS items! ");

        // nsi_1 : WoS items 
        // nsi_2 : _items items missing doi 
        $query = 'UPDATE nextico_crawler_wos_items nsi_1  
            JOIN nextico_structure_items nsi_2 ON nsi_1.wos_id = nsi_2.wos_id  
            SET nsi_2.doi = nsi_1.doi 
            WHERE nsi_1.doi IS NOT NULL AND nsi_1.doi <> "" AND (nsi_2.doi IS NULL OR nsi_2.doi = "")';

        try {
            $affected = DB::update($query);
        } catch (\Exception $e) {
            die($e->getMessage());
        }

        return $this->info(" Updated $affected missing DOIs based on WoS items! ");
    }

    /**
     * Bulk update DOIs in ElasticSearch
     */
    public function updateMissingDoisInES()
    {
        $this->info(" Started updating DOIs from DB to ElasticSearch! ");

        $fromUpdatedAt = $this->option('fromUpdatedAt', null);

        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");

        $affected = ImportClass::syncDoisFromDbToEs($bar, $fromUpdatedAt);

        $bar->finish();

        return $this->info(" Updated $affected DOIs from DB to ElasticSearch! ");
    }

    public function parseItem($item)
    {
        $wosItemData = $this->wosItemParserGeneric->parseItem($item);

        return $wosItemData;
    }
}
