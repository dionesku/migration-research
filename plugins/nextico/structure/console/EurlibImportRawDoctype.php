<?php namespace Nextico\Structure\Console;

use DB;
use ApplicationException;
use Box\Spout\Reader\ReaderFactory;
use Box\Spout\Common\Type;
use Illuminate\Console\Command;
use Nextico\Structure\Models\ItemBase as ItemBaseModel;
use Nextico\Structure\Models\EurlibItem as EurlibItemModel;
use October\Rain\Database\Collection;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;




class EurlibImportRawDoctype extends Command
{
    
    /**
     * Parse EUR Library data and update the doctypes  
     * run it like this: php artisan eurlib-import-raw-doctype
     * or: php artisan eurlib-import-raw-doctype -l 500 to limit the process to 500 items 
     * data is updated in nextico_structure_eurlib_items 
     * 
     * @var string The console command name.
     */
    protected $name = 'eurlib-import-raw-doctype';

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
            ['limit', '-l', InputOption::VALUE_OPTIONAL, 'Limit the number of import to sync. Default: All', null],
        ];
    }

    /**
     * Execute the console command.
     * @return void
     */
    public function handle()
    {        
        $limit = $this->option('limit', null);
        $count = 0;
        $chunkSize = 1000;

        $this->info(" Started importing EURLIB doctypes ");

        $baseQuery = DB::table('nextico_structure_eurlib_items AS nsei')
                ->select('nsei.wos_id', 'nsei.raw_json')
                ->orderBy('id');

        if($limit > 0) {
            $total = min($limit, $baseQuery->count());
        }
        else {
            $total = $baseQuery->count();
        }

        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");
        $bar->start($total);

        $baseQuery->chunk($chunkSize, function($items) use(&$count, &$bar, $total, $limit) {

            $insertString = '';
            $values = [];

            foreach ($items as $item) {

                $rawData = json_decode($item->raw_json, true);
                $insertString .= '(?, ?, ?), ';
                $values[] = $rawData['UID'];

                $doctype = is_array($rawData['static_data']['summary']['doctypes']['doctype']) ? $rawData['static_data']['summary']['doctypes']['doctype'][0] : $rawData['static_data']['summary']['doctypes']['doctype'];

                $values[] = $doctype;
                $values[] = self::getWosContentTypeMappings($doctype);
            
                $bar->advance();
            }

            $insertString = rtrim($insertString, ", ");
            try {
                \DB::insert('INSERT INTO nextico_structure_eurlib_items (`wos_id`, `original_doctype`, `cm_doctype`) VALUES ' . $insertString . ' ON DUPLICATE KEY UPDATE `original_doctype`=VALUES(`original_doctype`), `cm_doctype`=VALUES(`cm_doctype`)', $values);
                $count += count($items);

            } catch (\Exception $e) {
                die($e->getMessage());
            }

            if($total && $count >= $total) {
                return false;
            }
            
        });

        $bar->finish();

        return $this->info(" Finished importing EURLIB doctypes");

        return false;

        dd($rawData['static_data']['summary']['doctypes']['doctype']);
    }

    /**
     * Get the mappings between the WoS content types and CM content types 
     * If $wosContentType is supplied, return the corresponding CM type ID
     */
    protected static function getWosContentTypeMappings($wosContentType = '') 
    {
        $mappings = [
            'Article' => 2,
            'Bibliography' => 0,
            'Biographical-Item' => 0,
            'Book' => 3,
            'Book Chapter' => 4,
            'Book Review' => 2,
            'Chronology' => 0,
            'Correction' => 2,
            'Correction, Addition' => 2,
            'Discussion' => 2,
            'Editorial Material' => 2,
            'Film Review' => 0,
            'Item About an Individual' => 2,
            'Letter' => 0,
            'Meeting Abstract' => 0,
            'News Item' => 0,
            'Note' => 2,
            'Reprint' => 2,
            'Retraction' => 0,
            'Review' => 2,
            'Software Review' => 0,
            'TV Review, Radio Review' => 0,
        ];

        if($wosContentType) {
            if(isset($mappings[$wosContentType])) {
                return $mappings[$wosContentType];
            }
            return null;
        }

        return $mappings;
    }

}
