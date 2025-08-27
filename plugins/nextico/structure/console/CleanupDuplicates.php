<?php namespace Nextico\Structure\Console;

use October\Rain\Exception\ApplicationException;
use DB;
use Illuminate\Console\Command;
use Symfony\Component\Console\Input\InputOption;
use Schema;



class CleanupDuplicates extends Command
{
    
    /**
     * Search the database for duplicate items or publishers and try to unify them under a single model 
     * 
     * @var string The console command name.
     */
    protected $name = 'cleanup-duplicates';

    /**
     * @var string The console command description.
     */
    protected $description = 'Unify duplicate items or publishers under the same model';
    
    /**
     * Get the console command options.
     * @return array
     */
    protected function getOptions()
    {
        return [
            ['type', '-t', InputOption::VALUE_REQUIRED, 'The type of cleanup: i for items, p for publishers, a for all', null],
        ];
    }

    /**
     * Execute the console command.
     * @return void
     */
    public function handle()
    {        
        $type = $this->option('type', null);

        if(!in_array($type, ['items', 'publishers', 'journals', 'authors', 'all'])) {
            throw new ApplicationException('You need to specify the type of cleanup: items, publishers, journals, authors, all');
        }

        $this->info(" Started cleaning up database ");


        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");

        // if we selected Journals or all 
        if(in_array($type, ['journals', 'all'])) {
            $this->cleanupJournals('issn', $bar);
            $this->cleanupJournals('eissn', $bar);
        }

        // if we selected authors or all 
        if(in_array($type, ['items', 'all'])) {
            $this->cleanupDuplicateDois($bar);
        }

        // if we selected authors or all 
        if(in_array($type, ['authors', 'all'])) {
            $this->deleteOrphanAuthors(); 
        }

        return $this->info(" Finished cleaning up database");
    }

    protected function cleanupDuplicateDois(&$bar = null) 
    {
        $fieldsToCheck = [
            "parent_id", 
            "type", 
            "book_type", 
            "title", 
            "original_title", 
            "subtitle", 
            "original_subtitle", 
            "abstract", 
            "original_abstract", 
            "journal_id", 
            "issue", 
            "volume", 
            "page_numbers", 
            "publisher_id", 
            "year", 
            "end_year", 
            "authors_affilitations", 
            "doi", 
            "issn", 
            "eissn", 
            "isbn", 
            "eisbn", 
            "lccn", 
            "oclc", 
            "url", 
            "access_type", 
            "language", 
            "online_publication_date", 
            "table_of_contents", 
            "edition", 
            "total_number_of_pages", 
            "location", 
            "parent_entity", 
            "project_acronym", 
            "project_id", 
            "funding_organisation_id", 
            "dataset_id", 
            "organisation_id", 
            "frequency", 
            "status", 
            "scopus_type", 
            "scopus_subtype", 
            "unpaywall_genre", 
            "scopus_id", 
            "imported_data", 
            "source_item_id", 
            "scopus_pii", 
            "created_ip", 
            "updated_ip", 
            "item_number", 
            "meta_data", 
            "manual_submission", 
            "citations_count", 
            "wos_id", 
            "wos_citations_count", 
            "wos_citations_last_updated", 
            "layer_1", 
        ];
        
        
        $itemsData = DB::select('select nse.* from nextico_structure_items AS nse join (
            select count(*) cnt, doi from nextico_structure_items nse 
            where doi is not null and doi <> "" 
            group by doi 
            having cnt > 1) AS nse1 ON nse.doi = nse1.doi order by nse.doi, nse.id desc');

        $processedItems = [];
        $idsToKeep = [];
        $idsToDelete = [];

        foreach($itemsData as $v) {
            $doi = strtolower($v->doi);
            if(!isset($processedItems[$doi])) {
                $processedItems[$doi] = $v;
                $idsToKeep[] = $v->id;
            }
            else {
                foreach($fieldsToCheck as $fieldName) {
                    if(empty($processedItems[$doi]->{$fieldName}) && !empty($v->{$fieldName})) {
                        $processedItems[$doi]->{$fieldName} = $v->{$fieldName};
                    }
                }
                $idsToDelete[] = $v->id;
            }
        }

        // drop the unique index from wos_id column while we do the updates 
        // so it doesn't throw an error when we try to update items with the same wos_id 
        Schema::table('nextico_structure_items', function($table)
        {
            $sm = Schema::getConnection()->getDoctrineSchemaManager();
            $indexesFound = $sm->listTableIndexes('nextico_structure_items');

            if(array_key_exists("wos_id_unique", $indexesFound)) {
                $table->dropUnique('wos_id_unique');
            }
        });

        $total = count($processedItems); 

        $bar && $bar->start($total);

        foreach($processedItems as $doi => $item) {
            Db::table('nextico_structure_items')
            ->where('id', $item->id)
            ->update((array)$item);

            $bar && $bar->advance();
        }

        $bar && $bar->finish();

        // DELETE THE DUPLICATES 
        $totalToDelete = count($idsToDelete);

        $bar->start($totalToDelete);

        $chunksToDelete = array_chunk($idsToDelete, 100);
        foreach($chunksToDelete as $ids) {
            Db::table('nextico_structure_items')
            ->whereIn('id', $ids)
            ->delete();

            $bar && $bar->advance(count($ids));
        }
        $bar && $bar->finish();

        // ADD BACK THE UNIQUE INDEX 
        Schema::table('nextico_structure_items', function($table)
        {
            $table->unique('wos_id', 'wos_id_unique');
        });

        dump($total, $totalToDelete);
    }

    /**
     * Delete entities from the entities table that are not 
     */
    protected function deleteOrphanAuthors() 
    {
        $this->info(" Started removing orphan author entities ");

        $result = DB::delete('DELETE nse.* FROM nextico_structure_entities nse LEFT JOIN nextico_structure_entity_item nsei ON nse.id = nsei.entity_id WHERE nse.type=1 AND nsei.item_id IS NULL');

        $this->info(" Finished removing orphan author entities ");

        dump('Deleted: ' . $result . ' orphan author entities');   
    }

    /**
     * Find different journals that have the same issn and "move" the children of all the older ones under the latest one 
     * then delete the orphan older journals
     */
    protected function cleanupJournals($field = 'issn', &$bar = null) 
    {
        $this->info(" Started removing Journal duplicates by " . $field);

        $result = DB::table('nextico_structure_items')
            ->select('id', 'title', 'issn', 'eissn')
            ->where('type', 1) 
            ->whereNotNull($field)
            ->where($field, '<>', '')
            ->orderBy('id', 'desc') 
            ->get();

        $jorunalsToKeep = [];
        $journalsToRemove = [];
        $journalsToRemoveIds = [];
        $journalsIdsToRemove = [];
        $journalsIdsToKeep = [];

        foreach($result as $v) {
            $issn = $v->{$field};

            if(!isset($jorunalsToKeep[$issn])) {
                $jorunalsToKeep[$issn] = $v;
                $journalsIdsToKeep[] = $v->id;
            }
            else {
                $journalsToRemove[$issn][] = $v;
                $journalsToRemoveIds[$issn][] = $v->id;
                $journalsIdsToRemove[] = $v->id;
            }
        }

        // // GET THE INITIAL IDS AND COUNTERS FOR THE JOURNALS TO KEEP
        // $journalsToKeepCounters = DB::table('nextico_structure_items')
        //     ->select(Db::raw('parent_id, ' . $field . ' as issn, count(id) cnt')) 
        //     ->whereIn('parent_id', $journalsIdsToKeep)
        //     ->groupBy('parent_id')
        //     ->get();

        // // GET THE INITIAL IDS AND COUNTERS FOR THE JOURNALS TO REMOVE 
        // $journalsToRemoveCounters = DB::table('nextico_structure_items')
        //     ->select(Db::raw('parent_id, ' . $field . ' as issn, count(id) cnt')) 
        //     ->whereIn('parent_id', $journalsIdsToRemove)
        //     ->groupBy('parent_id')
        //     ->get();

        // PERFORM THE ACTUAL MOVING FROM THE OLD PARENTS (JOURNALS) TO THE NEW ONES 
        $cnt = 0;
        $bar && $bar->start(count($journalsIdsToRemove));

        foreach($journalsToRemoveIds as $issn => $issnIds) {
            Db::table('nextico_structure_items')
            ->whereIn('parent_id', $issnIds)
            ->update(['parent_id' => $jorunalsToKeep[$issn]->id]);
            $cnt++;

            $bar && $bar->advance(count($issnIds));
        }

        $bar && $bar->finish();

        // REMOVE THE OLD, ORPHAN JOURNALS 
        $deleted = DB::table('nextico_structure_items')
            ->whereIn('id', $journalsIdsToRemove)
            ->delete();

        $this->info(" Finished removing Journal duplicates by " . $field);

        dump('Updated: ' . $cnt . ' journals. Deleted: ' . $deleted . ' duplicated journals!');
    }

}
