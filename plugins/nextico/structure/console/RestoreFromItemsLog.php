<?php namespace Nextico\Structure\Console;

use October\Rain\Exception\ApplicationException;
use DB;
use Illuminate\Console\Command;
use Symfony\Component\Console\Input\InputOption;
use Schema;



class RestoreFromItemsLog extends Command
{
    
    /**
     * Find items from nextico_structure_items_log which are missing in nextico_structure_items 
     * and restore them  
     * 
     * @var string The console command name.
     */
    protected $name = 'restore-from-items-log';

    /**
     * @var string The console command description.
     */
    protected $description = 'Find items from nextico_structure_items_log which are missing in nextico_structure_items and restore them';

    protected $bar;
    
    /**
     * Execute the console command.
     * @return void
     */
    public function handle()
    {        

        $this->bar = $this->output->createProgressBar();
        $this->bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");

        $this->restoreFromItemsLog(); 

    }

    protected function restoreFromItemsLog() 
    {

        $this->info(" Started restoring items from items_log ");

        $rows = DB::table('nextico_structure_items_log as nsil')
            ->leftJoin('nextico_structure_items as nsi', 'nsil.item_id', '=', 'nsi.id')
            ->select('nsil.*')
            ->whereNull('nsi.id')
            //->where('nsil.item_id', 410363)
            ->orderBy('nsil.item_id', 'asc')
            ->orderBy('nsil.id', 'desc')
            //->limit(10)
            ->get();

        dd(count($rows));

        $items = [];

        foreach($rows as $row) {
            $itemId = $row->item_id;
            if(!isset($items[$itemId])) {
                $items[$itemId] = json_decode($row->item_data, true);
            }
        }

        $total = count($items);
        $this->bar->start($total);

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

        foreach($items as $item) {

            Db::beginTransaction();

            $authors = array_get($item, 'authors');
            unset($item['authors']);

            $taxonomies = array_get($item, 'taxonomies');
            unset($item['taxonomies']);

            $publisher = array_get($item, 'publisher');
            unset($item['publisher']);

            $keywords = array_get($item, 'keywords'); 
            unset($item['keywords']);

            unset($item['controllerName']);

            if(isset($item['online_publication_date']) && preg_match('#^([\d]{2})\.([\d]{2})\.([\d]{4})$#', $item['online_publication_date'], $matches)) {
                unset($matches[0]);
                $item['online_publication_date'] = implode('-', array_reverse($matches));
            }

            if($item['manual_submission'] == 1) {
                $item['layer_1'] = 1;
            }
            
            // dump($item['id']);

            // insert item data 
            $sql = 'INSERT INTO nextico_structure_items (' . implode(', ', array_keys($item)) . ') VALUES(' . implode(', ', array_fill(0, count($item), '?')) . ') ON DUPLICATE KEY UPDATE updated_at = VALUES(updated_at)';
            $result = DB::insert($sql, array_values($item));
            // dump('Item data for ' . $item['id'] . ': ' . $result); 

            // insert authors data and relations 
            if(!empty($authors)) {
                $authorsKeys = [];
                $authorsValues = [];
                $authorsPivotKeys = [];
                $authorsPivotValues = [];

                foreach($authors as $author) {
                    $authorsPivotKeys[] = '(' . implode(', ', array_fill(0, count($author['pivot']), '?')) . ')';
                    $authorPivot = $author['pivot'];
                    $authorsPivotValues = array_merge($authorsPivotValues, array_values($authorPivot));
                    unset($author['pivot']);

                    $authorsKeys[] = '(' . implode(', ', array_fill(0, count($author), '?')) . ')';
                    $authorsValues = array_merge($authorsValues, array_values($author));
                }

                if(!empty($authorsKeys)) {
                    $sql = 'INSERT INTO nextico_structure_entities (' . implode(', ', array_keys($author)) . ') VALUES ' . implode(', ', $authorsKeys) . ' ON DUPLICATE KEY UPDATE updated_at = VALUES(updated_at)';
                    $result = DB::insert($sql, $authorsValues);
                    // dump('Authors ' . $result); 
                }

                if(!empty($authorsPivotKeys)) {
                    $sql = 'INSERT INTO nextico_structure_entity_item (' . implode(', ', array_keys($authorPivot)) . ') VALUES ' . implode(', ', $authorsPivotKeys) . ' ON DUPLICATE KEY UPDATE entity_role = VALUES(entity_role)';
                    $result = DB::insert($sql, $authorsPivotValues);
                    // dump('Authors pivots ' . $result); 
                }
            }
            

            // insert publishers data
            if(!empty($publisher)) {
                $sql = 'INSERT INTO nextico_structure_entities (' . implode(', ', array_keys($publisher)) . ') VALUES(' . implode(', ', array_fill(0, count($publisher), '?')) . ') ON DUPLICATE KEY UPDATE updated_at = VALUES(updated_at)';
                $result = DB::insert($sql, array_values($publisher));
                // dump('Publisher ' . $result);
            }

            // insert taxonomy relations 
            if(!empty($taxonomies)) {
                $taxonomyPivotKeys = [];
                $taxonomyPivotValues = [];

                foreach($taxonomies as $taxonomy) {
                    $taxonomyPivotKeys[] = '(' . implode(', ', array_fill(0, count($taxonomy['pivot']), '?')) . ')';
                    $taxonomyPivot = $taxonomy['pivot'];
                    $taxonomyPivotValues = array_merge($taxonomyPivotValues, array_values($taxonomyPivot));
                    unset($taxonomyPivot['pivot']);
                }

                if(!empty($taxonomyPivotValues)) {
                    $sql = 'INSERT INTO nextico_structure_item_taxonomy (' . implode(', ', array_keys($taxonomyPivot)) . ') VALUES ' . implode(', ', $taxonomyPivotKeys) . ' ON DUPLICATE KEY UPDATE item_id = item_id';
                    $result = DB::insert($sql, $taxonomyPivotValues);
                    // dump('Taxonomy pivots ' . $result); 
                }
            }

            // insert keywords data and relations 
            if(!empty($keywords)) {
                $keywordsKeys = [];
                $keywordsValues = [];
                $keywordsPivotKeys = [];
                $keywordsPivotValues = [];

                foreach($keywords as $keyword) {
                    $keywordsPivotKeys[] = '(' . implode(', ', array_fill(0, count($keyword['pivot']), '?')) . ')';
                    $keywordPivot = $keyword['pivot'];
                    $keywordsPivotValues = array_merge($keywordsPivotValues, array_values($keywordPivot));
                    unset($keyword['pivot']);

                    $keywordsKeys[] = '(' . implode(', ', array_fill(0, count($keyword), '?')) . ')';
                    $keywordsValues = array_merge($keywordsValues, array_values($keyword));
                }

                if(!empty($keywordsKeys)) {
                    $sql = 'INSERT INTO nextico_structure_keywords (' . implode(', ', array_keys($keyword)) . ') VALUES ' . implode(', ', $keywordsKeys) . ' ON DUPLICATE KEY UPDATE updated_at = VALUES(updated_at)';
                    $result = DB::insert($sql, $keywordsValues);
                    // dump('Keywords ' . $result); 
                }

                if(!empty($keywordsPivotKeys)) {
                    $sql = 'INSERT INTO nextico_structure_item_keyword (' . implode(', ', array_keys($keywordPivot)) . ') VALUES ' . implode(', ', $keywordsPivotKeys) . ' ON DUPLICATE KEY UPDATE item_id=item_id';
                    $result = DB::insert($sql, $keywordsPivotValues);
                    // dump('Keywords pivots ' . $result); 
                }
            }
            
            $this->bar->advance();
            
            Db::commit();
            
        }
        
        $this->bar->finish();

        // ADD BACK THE UNIQUE INDEX 
        Schema::table('nextico_structure_items', function($table)
        {
            //$table->unique('wos_id', 'wos_id_unique');
        });

        dd(count($items)); 

        
        return $this->info(" Finished restoring " . $total . " items from items_log");
    }

    public function getExpandedQuery($sql, $itemValues) 
    {
        foreach($itemValues as $k => $v) {
            if($v !== null) {
                $itemValues[$k] = '"' . $v . '"';
            }
            else {
                $itemValues[$k] = 'NULL';
            }
        }

        return vsprintf(str_replace('?', '%s', $sql), $itemValues);
    }


}
