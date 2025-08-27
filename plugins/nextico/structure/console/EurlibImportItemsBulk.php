<?php namespace Nextico\Structure\Console;

use DB;
use ApplicationException;
use Box\Spout\Reader\ReaderFactory;
use Box\Spout\Common\Type;
use Config;
use Illuminate\Console\Command;
use Nextico\Structure\Models\ItemBase as ItemBaseModel;
use Nextico\Structure\Models\Journal as JournalModel;
use Nextico\Structure\Models\EurlibItem as EurlibItemModel;
use Nextico\Structure\Models\Entity as EntityModel;
use Nextico\Structure\Classes\Import as ImportClass;
use October\Rain\Database\Collection;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;




class EurlibImportItemsBulk extends Command
{
    
    /**
     * Parse EUR Library data and update the doctypes  
     * run it like this: php artisan eurlib-import-items-bulk
     * or: php artisan eurlib-import-items-bulk -l 500 to limit the process to 500 items 
     * data is imported in nextico_structure_items 
     * 
     * @var string The console command name.
     */
    protected $name = 'eurlib-import-items-bulk';

    /**
     * @var string The console command description.
     */
    protected $description = 'Parse and update EUR Lib items doctype';
    
    /**
     * Get the console command options.
     * @return array
     */
    protected function getOptions()
    {
        return [
            ['skip',        '-s', InputOption::VALUE_OPTIONAL, 'Skip this number of items. Default: 0', 0],
            ['limit',       '-l', InputOption::VALUE_OPTIONAL, 'Limit the number of import to sync. Default: All', null],
            ['operationId', '-o', InputOption::VALUE_OPTIONAL, 'Select only a particular operation to perform. Default: All', null],
            ['chunkSize',   '-c', InputOption::VALUE_OPTIONAL, 'Select the chunksize of the operations. Default: 100', 100],
        ];
    }

    /**
     * Execute the console command.
     * @return void
     */
    public function handle()
    {        
        $skip = $this->option('skip', null);
        $limit = $this->option('limit', null);
        $operationId = $this->option('operationId', null);
        $chunkSize = $this->option('chunkSize', 100);

        $operations = [
            1 => 'populatePublisherNames',
            2 => 'populateParentTitles', 
            3 => 'populateAuthorsAsEntities', 
            4 => 'populateKeywordsFromXml', 
            5 => 'populatePublishersAsEntities', 
            6 => 'populateJournalsAsItems', 

            10 => 'self::insertBulkItems',

            20 => 'self::deleteWosDoiDuplicates',
            21 => 'self::deleteOlderDoiDuplicates',
            22 => 'self::deleteOrphanEntityItemAssociations',

            30 => 'self::associateAuthorsToItems',

            40 => 'self::updateMissingWosDois',
            41 => 'self::updateMissingDoisInES',
        ];

        if(isset($operations[$operationId])) {
            $operationMethod = $operations[$operationId];
            call_user_func([$this, $operationMethod], $chunkSize, $limit, $skip);    
        }
        else {
            foreach($operations as $operationId => $operationName) {
                $operationMethod = $operations[$operationId];
                call_user_func([$this, $operationMethod], $chunkSize, $limit, $skip);    
            }
        }


        dd('xxxx'); 
        
    }

    /**
     * Extract the name of the item publisher from xml 
     */
    public static function getXmlItemPublisherInfo($xml, $field = null) 
    {
        // get the publisher info 
        $publisherInfo['publisher_name'] = (string)$xml->static_data->summary->publishers->publisher->names->name->display_name;
        $fullAddress = (string)$xml->static_data->summary->publishers->publisher->address_spec->full_address;
        $fullAddressArray = explode(',', $fullAddress);
        $publisherCountry = trim(array_pop($fullAddressArray));
        $publisherInfo['publisher_country'] = $publisherCountry;
        $publisherInfo['publisher_city'] = (string)$xml->static_data->summary->publishers->publisher->address_spec->city;

        if(isset($publisherInfo[$field])) {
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
        foreach($xml->static_data->summary->names->name as $authorData) {
            $authors[] = [
                'first_name' => (string)$authorData->first_name,
                'last_name' => (string)$authorData->last_name,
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
        foreach($titles as $title) {
            $titleType = (string)$title['type'];
            if($titleType == 'source') {
                $parentTitle = (string)$title;
            }
        }
        return $parentTitle;
    }

    /**
     * Go through all the WoS items and extract the parent elements for journal articles 
     * then update the eurlib_items.parent_title with these 
     */
    public function populateAuthorsAsEntities($chunkSize = 100, $limit = null, $skip = 0) 
    {

        $baseQuery = DB::table('nextico_structure_eurlib_items AS nsei')
                ->select('nsei.raw_xml')
                ->where('cm_doctype', 2)
                ->orderBy('id');

        $total = $baseQuery->count() - $skip;

        if($skip) {
            $baseQuery->skip($skip)->take($total);
        }

        $authorsTotal = 0;

        if($limit > 0) {
            $total = min($limit, $total);
        }

        $this->info(" Started inserting authors as entities ");

        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");
        $bar->start($total);

        $baseQuery->chunk($chunkSize, function($items) use(&$count, &$bar, $total, &$authorsTotal) {

            $insertString = '';
            $values = [];

            foreach ($items as $item) {

                $xml = new \SimpleXMLElement($item->raw_xml);

                $authors = self::getXmlAuthorsInfo($xml);

                foreach($authors as $author) {

                    $insertString .= '(?, ?, ?, ?), ';

                    $values[] = 1; // type
                    $values[] = $author['wos_entity_id']; 
                    $values[] = $author['first_name']; 
                    $values[] = $author['last_name']; 

                    $authorsTotal++;
                }

                $bar->advance();
            }

            $insertString = rtrim($insertString, ", ");

            try {
                \DB::insert('INSERT INTO nextico_structure_entities (`type`, `wos_entity_id`, `first_name`, `last_name`) VALUES ' . $insertString . ' ON DUPLICATE KEY UPDATE `wos_entity_id`=VALUES(`wos_entity_id`)', $values);
                $count += count($items);

            } catch (\Exception $e) {
                die($e->getMessage());
            }

            if($total && $count >= $total) {
                return false;
            }
            
        });

        $bar->finish();

        return $this->info(" Finished inserting authors as entities. Processed $authorsTotal authors. ");
    }

    /**
     * Go through all the WoS items and extract the parent elements for journal articles 
     * then update the eurlib_items.parent_title with these 
     */
    public function populateKeywordsFromXml($chunkSize = 100, $limit = null, $skip = 0) 
    {

        $baseQuery = DB::table('nextico_structure_eurlib_items AS nsei')
                ->select('nsei.raw_xml')
                ->where('cm_doctype', 2)
                ->orderBy('id');

        $total = $baseQuery->count() - $skip;

        if($skip) {
            $baseQuery->skip($skip)->take($total);
        }

        $keywordsTotal = 0;

        if($limit > 0) {
            $total = min($limit, $total);
        }

        $this->info(" Started inserting keywords ");

        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");
        $bar->start($total);

        $baseQuery->chunk($chunkSize, function($items) use(&$count, &$bar, $total, &$keywordsTotal) {

            $insertString = '';
            $values = [];

            foreach ($items as $item) {

                $xml = new \SimpleXMLElement($item->raw_xml);

                if($xml->static_data->fullrecord_metadata->keywords) {
                    foreach($xml->static_data->fullrecord_metadata->keywords->children() as $keyword) {
                        $kwd = trim(mb_strtolower((string)$keyword));
                        if(!empty($kwd) && strlen($kwd) < 40) {
                            $insertString .= '(?), ';
                            $values[] = mb_strtolower((string)$keyword); 
                            $keywordsTotal++;
                        }
                    }
                }
                

                $bar->advance();
            }

            $insertString = rtrim($insertString, ", ");
            if(!empty($insertString)) {
                try {
                    \DB::insert('INSERT INTO nextico_structure_keywords (`title`) VALUES ' . $insertString . ' ON DUPLICATE KEY UPDATE `updated_at`=NOW()', $values);
                    $count += count($items);
    
                } catch (\Exception $e) {
                    die($e->getMessage());
                }
            }
            

            if($total && $count >= $total) {
                return false;
            }
            
        });

        $bar->finish();

        return $this->info(" Finished inserting keywords. Processed $keywordsTotal keywords. ");
    }

    /**
     * Go through all the WoS items and extract the parent elements for journal articles 
     * then update the eurlib_items.parent_title with these 
     */
    public function populatePublisherNames($chunkSize = 100, $limit = null) 
    {

        $baseQuery = DB::table('nextico_structure_eurlib_items AS nsei')
                ->select('nsei.raw_xml')
                ->where('cm_doctype', 2)
                ->orderBy('id');

        $total = $baseQuery->count();
        if($limit > 0) {
            $total = min($limit, $total);
        }

        $this->info(" Started populating publisher names ");

        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");
        $bar->start($total);



        $baseQuery->chunk($chunkSize, function($items) use(&$count, &$bar, $total) {

            $insertString = '';
            $values = [];

            foreach ($items as $item) {

                $xml = new \SimpleXMLElement($item->raw_xml);

                $insertString .= '(?, ?), ';
                
                $publisherName = self::getXmlItemPublisherInfo($xml, 'publisher_name');

                $values[] = (string)$xml->UID;
                $values[] = $publisherName;
            
                $bar->advance();
            }

            $insertString = rtrim($insertString, ", ");

            try {
                \DB::insert('INSERT INTO nextico_structure_eurlib_items (`wos_id`, `publisher_name`) VALUES ' . $insertString . ' ON DUPLICATE KEY UPDATE `publisher_name`=VALUES(`publisher_name`)', $values);
                $count += count($items);

            } catch (\Exception $e) {
                die($e->getMessage());
            }

            if($total && $count >= $total) {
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
    public function populatePublishersAsEntities($chunkSize = 100, $limit = null, $skip = 0) 
    {

        $baseQuery = DB::table('nextico_structure_eurlib_items AS nsei')
                ->select('nsei.publisher_name', 'nsei.raw_xml')
                ->groupBy('nsei.publisher_name')
                ->where('cm_doctype', 2)
                ->orderBy('id');

        $total = $baseQuery->count() - $skip;

        if($skip) {
            $baseQuery->skip($skip)->take($total);
        }

        $publishersTotal = 0;

        if($limit > 0) {
            $total = min($limit, $total);
        }

        $this->info(" Started inserting publisher entitites ");

        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");
        $bar->start($total);

        $baseQuery->chunk($chunkSize, function($items) use(&$count, &$bar, $total, &$publishersTotal) {

            $insertString = '';
            $values = [];

            foreach ($items as $item) {

                $xml = new \SimpleXMLElement($item->raw_xml);

                $publsherInfo = self::getXmlItemPublisherInfo($xml);

                $entityModel = EntityModel::firstOrNew([
                    'organisation_name' => $publsherInfo['publisher_name'],
                    'source_type' => 5, // WoS import 
                ]);

                $entityModel->fill([
                    'type' => 2, 
                    'organisation_name' => $publsherInfo['publisher_name'],
                    'city' => $publsherInfo['publisher_city'],
                    'country' => $publsherInfo['publisher_country'],
                    'source' => 5,
                ])->save();

                $publishersTotal++;

                $bar->advance();
            }

            if($total && $count >= $total) {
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
    public function populateParentTitles($chunkSize = 100, $limit = null) 
    {

        $baseQuery = DB::table('nextico_structure_eurlib_items AS nsei')
                ->select('nsei.raw_xml')
                ->where('cm_doctype', 2)
                ->orderBy('id');

        $total = $baseQuery->count();
        if($limit > 0) {
            $total = min($limit, $total);
        }

        $this->info(" Started populating parent titles ");

        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");
        $bar->start($total);



        $baseQuery->chunk($chunkSize, function($items) use(&$count, &$bar, $total) {

            $insertString = '';
            $values = [];

            foreach ($items as $item) {

                $xml = new \SimpleXMLElement($item->raw_xml);

                $insertString .= '(?, ?), ';
                
                $parentTitle = self::getXmlItemParentTitle($xml);

                $values[] = (string)$xml->UID;
                $values[] = $parentTitle;
            
                $bar->advance();
            }

            $insertString = rtrim($insertString, ", ");

            try {
                \DB::insert('INSERT INTO nextico_structure_eurlib_items (`wos_id`, `parent_title`) VALUES ' . $insertString . ' ON DUPLICATE KEY UPDATE `parent_title`=VALUES(`parent_title`)', $values);
                $count += count($items);

            } catch (\Exception $e) {
                die($e->getMessage());
            }

            if($total && $count >= $total) {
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
    public function populateJournalsAsItems($chunkSize = 200, $limit = null, $skip = 0) 
    {

        $baseQuery = DB::table('nextico_structure_eurlib_items AS nsei')
                ->select('nsei.id', 'nsei.parent_title', 'nsei.raw_xml')
                ->groupBy('nsei.parent_title')
                ->where('cm_doctype', 2)
                ->orderBy('id');

        $total = $baseQuery->count() - $skip;

        if($skip) {
            $baseQuery->skip($skip)->take($total);
        }

        $processedTotal = 0;

        if($limit > 0) {
            $total = min($limit, $total);
        }

        $this->info(" Started inserting journal items ");

        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");
        $bar->start($total);

        $baseQuery->chunk($chunkSize, function($items) use(&$count, &$bar, $total, &$processedTotal) {

            $insertString = '';
            $values = [];

            foreach ($items as $item) {

                $xml = new \SimpleXMLElement($item->raw_xml);

                $itemData = [
                    'type' => 1, 
                    'title' => $item->parent_title,
                    'source' => 5,
                ];

                // get DOI, ISSN, EISSN etc. 
                foreach($xml->dynamic_data->cluster_related->identifiers->identifier as $d) {

                    $d = (array)$d;

                    if(in_array($d['@attributes']['type'], ['issn', 'eissn'])) {
                        $itemData[$d['@attributes']['type']] = $d['@attributes']['value'];
                    }
                }

                $itemModel = JournalModel::firstOrNew([
                    'title' => $item->parent_title,
                    'source_type' => 5, // WoS import 
                ]);

                // disable the validation rules 
                $itemModel->rules = [];
                $itemModel->fill($itemData)->save();

                $processedTotal++;

                $bar->advance();

                print_r($itemData); 
            }

            if($total && $count >= $total) {
                return false;
            }
            
        });

        $bar->finish();

        return $this->info(" Finished inserting journal items. Processed $processedTotal journals. ");
    }

    public function insertBulkItems($chunkSize = 100, $limit = null, $skip = 0) 
    {
        $count = 0;

        $this->info(" Started bulk importing EURLIB items ");

        $baseQuery = DB::table('nextico_structure_eurlib_items AS nsei')
                ->select('nsei.wos_id', 'nsei.raw_xml', 'nsei.original_doctype', 'nsei.cm_doctype')
                ->whereIn('cm_doctype', [2])
                ->where('original_doctype', '<>', 'Book Review')
                ->orderBy('id');

        $total = $baseQuery->count() - $skip;

        if($skip) {
            $baseQuery = $baseQuery->skip($skip)->take($total);
        }

        if($limit > 0) {
            $total = min($limit, $total);
        }

        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");
        $bar->start($total);

        $languages = array_flip(Config::get('nextico.structure::language_codes'));

        // get the publishers 
        $publishers = EntityModel::where('type', 2)
            ->where('source_type', 5)
            ->get()->pluck('id', 'organisation_name');

        // get the parents 
        $parents = JournalModel::where('source_type', 5)
            ->get()->pluck('id', 'title');

        $baseQuery->chunk($chunkSize, function($items) use(&$count, &$bar, $total, $languages, $publishers, $parents) {

            // store one ? placeholder for each piece of info we add 
            $insertString = '';
            $insertStringArray = []; 
            $values = [];

            foreach ($items as $item) {

                // skip items that ar not of these types; 
                // it's faster to select them and then skip, than to filter them from the mysql select 
                if(!in_array($item->cm_doctype, [2])) {
                    continue;
                }

                $xml = new \SimpleXMLElement($item->raw_xml);

                // array of corresponding item data to match the placeholders  
                $itemData = [];

                $itemData['wos_id'] = (string)$xml->UID;
                $itemData['type'] = $item->cm_doctype;
                $itemData['source_type'] = 5;

                // get the item title and parent title if available 
                $titles = $xml->static_data->summary->titles->title;
                
                foreach($titles as $title) {
                    $titleType = (string)$title['type'];
                    if($titleType == 'source') {
                        $parentTitle = (string)$title;
                    }
                    elseif($titleType == 'item') {
                        $itemData['title'] = (string)$title;
                    }
                }

                $itemData['parent_id'] = $parents[mb_strtoupper($parentTitle)];

                // get DOI, ISSN, EISSN etc. 
                $identifiers = ['doi', 'issn', 'eissn'];
                $idData = [];
                foreach($xml->dynamic_data->cluster_related->identifiers->identifier as $d) {
                    $d = (array)$d;
                    if(in_array($d['@attributes']['type'], $identifiers)) {
                        $idData[$d['@attributes']['type']] = $d['@attributes']['value'];
                    }
                }
                foreach($identifiers as $identifier) {
                    if(isset($idData[$identifier])) {
                        $itemData[$identifier] = $idData[$identifier];
                    }
                    else {
                        $itemData[$identifier] = null;
                    }
                }

                // get the pub info 
                $pubinfo = ((array)$xml->static_data->summary->pub_info->attributes())['@attributes'];
                $itemData['year'] = array_get($pubinfo, 'pubyear');
                $itemData['issue'] = array_get($pubinfo, 'issue');
                $itemData['volume'] = array_get($pubinfo, 'vol');
                $itemData['online_publication_date'] = array_get($pubinfo, 'sortdate') ? date('Y-m-d', strtotime(array_get($pubinfo, 'sortdate'))) : null;

                // get the start and end pages 
                $startPage = (string)$xml->static_data->summary->pub_info->page['begin'];
                $endPage = (string)$xml->static_data->summary->pub_info->page['end'];
                if($startPage && $endPage) {
                    $itemData['page_numbers'] = $startPage . '-' . $endPage;
                }
                else {
                    $itemData['page_numbers'] = null;
                }

                // get the language info 
                foreach($xml->static_data->fullrecord_metadata->languages->language as $language) {
                    if((string)$language['type'] == 'primary') {
                        $itemData['language'] = array_get($languages, (string)$language);
                    }
                }

                // get the publisher info 
                $publisherInfo = self::getXmlItemPublisherInfo($xml);
                $itemData['publisher_id'] = $publishers[mb_strtoupper($publisherInfo['publisher_name'])];

                // get the authors info 
                /**
                $authorsData['authors'] = [];
                foreach($xml->static_data->summary->names->name as $authorData) {
                    $authorsData['authors'][] = [
                        'first_name' => (string)$authorData->first_name,
                        'last_name' => (string)$authorData->last_name,
                        'entity_role' => intval($authorData['seq_no']) == 1 ? 1 : 2,
                    ];
                }
                /** */

                // get the abstract
                $abstract = [];
                if((string)$xml->static_data->summary->pub_info['has_abstract'] == 'Y') {
                    foreach($xml->static_data->fullrecord_metadata->abstracts->abstract->abstract_text->children() as $child) {
                        $abstract[] = strip_tags($child->asXML());
                    }
                }
                $abstract = implode("\r\n", $abstract);
                $itemData['abstract'] = $abstract;

                // get the keywords 
                /** 
                $keywords = [];
                foreach($xml->static_data->fullrecord_metadata->keywords->children() as $keyword) {
                    $keywords[] = mb_strtolower((string)$keyword);
                }
                $itemData['keywords'] = implode(',', $keywords);
                /** */

                // get the citations count 
                $itemData['citations_count'] = intval($xml->dynamic_data->citation_related->tc_list->silo_tc['local_count']);

                $itemData['created_at'] = $itemData['updated_at'] = date('Y-m-d H:i:s');

                $insertStringArray[] = '(' . implode(', ', array_fill(0, count($itemData), '?')) . ')';

                $sqlFields = '`' . implode('`, `', array_keys($itemData)) . '`';
                $values = array_merge($values, array_values($itemData));

                $bar->advance();
                $count++;
            }

            $insertString = implode(', ', $insertStringArray);

            try {
                \DB::insert('INSERT INTO nextico_structure_items (' . $sqlFields . ') VALUES ' . $insertString . ' ON DUPLICATE KEY UPDATE `abstract`=VALUES(`abstract`), `citations_count`=VALUES(`citations_count`),`parent_id`=VALUES(`parent_id`), `publisher_id`=VALUES(`publisher_id`), `updated_at`=VALUES(`updated_at`) ', $values);

            } catch (\Exception $e) {
                die($e->getMessage());
            }

            if($total && $count >= $total) {
                return false;
            }
            
        });

        $bar->finish();

        return $this->info(" Finished bulk importing EURLIB items. Imported $count items! ");

        return false;

        dd($rawData['static_data']['summary']['doctypes']['doctype']);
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
            $affected = \DB::delete($query);
        }
        catch (\Exception $e) {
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
            $affected = \DB::delete($query);
        }
        catch (\Exception $e) {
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
            $affected = \DB::delete($query);
        }
        catch (\Exception $e) {
            die($e->getMessage());
        }
        
        return $this->info(" Deleted $affected orphan entity-item relations! ");
    }

    /**
     * Match WoS items to authors and insert the relations in the 
     * nextico_structure_entity_item pivot table 
     * with the corresponding roles 
     */
    public function associateAuthorsToItems($chunkSize = 200, $limit = null, $skip = 0) 
    {
        $this->info(" Started bulk sync EURLIB authors to items ");

        $count = 0;
        $pivotRelations = 0;

        $baseQuery = DB::table('nextico_structure_eurlib_items AS nsei')
                ->join('nextico_structure_items AS nsi', 'nsei.wos_id', '=', 'nsi.wos_id')
                ->select('nsi.id', 'nsi.doi', 'nsi.wos_id', 'nsei.raw_xml')
                ->whereNotNull('nsi.wos_id')
                ->where('nsi.wos_id', '<>', '')
                ->where('nsi.type', 2)
                ->orderBy('id');

        $total = $baseQuery->count() - $skip;

        if($skip) {
            $baseQuery = $baseQuery->skip($skip)->take($total);
        }

        if($limit > 0) {
            $total = min($limit, $total);
        }

        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");
        $bar->start($total);

        $baseQuery->chunk($chunkSize, function($items) use(&$count, &$bar, &$pivotRelations, $total) {



            // store one ? placeholder for each piece of info we add 
            $insertString = '';
            $insertStringArray = []; 
            $values = [];

            $authors = [];
            $itemsAuthorsData = [];
            $entityAuthorsData = [];

            // extract the authors from WoS data and associate with the items 
            foreach ($items as $item) {

                $xml = new \SimpleXMLElement($item->raw_xml);
                $itemId = $item->id;

                $authorsData = self::getXmlAuthorsInfo($xml);                

                // don't insert associations for items with more than 10 authors listed 
                if(count($authorsData) > 10) {
                    continue;
                }

                foreach($authorsData as $a) {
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
            if(!empty($entityAuthorsData)) {

                $authors = DB::table('nextico_structure_entities AS nse')
                ->select('nse.id', 'nse.wos_entity_id')
                ->whereIn('nse.wos_entity_id', $entityAuthorsData)
                ->where('nse.type', 1)
                ->get()
                ->pluck('id', 'wos_entity_id')
                ->toArray();
            }

            if(!empty($authors) && !empty($itemsAuthorsData)) {

                foreach($itemsAuthorsData as $itemId => $itemAuthors) {
                    foreach($itemAuthors as $wosEntityId => $entityRole) {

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

                $insertString = implode(', ', $insertStringArray);

                //dd($insertString, $values);
                //print_r($values); 

                try {
                    \DB::insert('INSERT INTO nextico_structure_entity_item (`entity_id`, `item_id`, `entity_role`) VALUES ' . $insertString . ' ON DUPLICATE KEY UPDATE `entity_role`=VALUES(`entity_role`)', $values);

                } catch (\Exception $e) {
                    die($e->getMessage());
                }
            }

            if($total && $count >= $total) {
                return false;
            }

        });

        $bar->finish();

        return $this->info(" Synced $count EURLIB items with $pivotRelations relations! ");


    }

    /**
     * Find previous imported items that have DOIs identical to the ones imported from WoS 
     * and delete the older ones (keep the ones from WoS)
     */
    public function updateMissingWosDois() 
    {

        // nsi_1 : WoS items 
        // nsi_2 : _items items missing doi 
        $query = 'UPDATE nextico_structure_eurlib_items nsi_1  
            JOIN nextico_structure_items nsi_2 ON nsi_1.wos_id = nsi_2.wos_id  
            SET nsi_2.doi = nsi_1.doi 
            WHERE nsi_1.doi IS NOT NULL AND nsi_1.doi <> "" AND (nsi_2.doi IS NULL OR nsi_2.doi = "")';

        try {
            $affected = \DB::update($query);
        }
        catch (\Exception $e) {
            die($e->getMessage());
        }
        
        return $this->info(" Updated $affected missing WoS DOIs! ");
    }

    /**
     * Bulk update DOIs in ElasticSearch
     */
    public function updateMissingDoisInES() 
    {

        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");
        
        $affected = ImportClass::syncDoisFromDbToEs($bar);

        $bar->finish();

        return $this->info(" Updated $affected missing DOIs! ");
    }

    

}
