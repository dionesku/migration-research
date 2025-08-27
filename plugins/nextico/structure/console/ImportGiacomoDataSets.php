<?php namespace Nextico\Structure\Console;

use DB;
use ApplicationException;
use Box\Spout\Reader\ReaderFactory;
use Box\Spout\Common\Type;
use Illuminate\Console\Command;
use Nextico\Structure\Models\ItemBase as ItemBaseModel;
use Symfony\Component\Console\Input\InputOption;




class ImportGiacomoDataSets extends Command
{
    
    /**
     * Import Giacomo XLS files with DataSets 
     * 
     * @var string The console command name.
     */
    protected $name = 'import-giacomo-data-sets';

    /**
     * @var string The console command description.
     */
    protected $description = 'Import Giacomo XLS files with DataSets';
    
    /**
     * Get the console command options.
     * @return array
     */
    protected function getOptions()
    {
        return [
            ['fileName', '-f', InputOption::VALUE_REQUIRED, 'The name of the XLSX file to import, without the extension'],
            ['limit', '-l', InputOption::VALUE_OPTIONAL, 'Limit the number of import to sync. Default: All', null],
            ['simulate', '-s', InputOption::VALUE_OPTIONAL, 'Simulate import. Do not insert items in DB. Default: false', 0],
            ['total', '-t', InputOption::VALUE_OPTIONAL, 'Manually specify the total number of rows', null],
        ];
    }

    /**
     * Execute the console command.
     * @return void
     */
    public function handle()
    {        
        $fileName = $this->option('fileName');
        $limit = $this->option('limit', null);
        $simulate = (bool)$this->option('simulate', 0);
        $total = $this->option('total', null);

        if(empty($fileName)) {
            throw new ApplicationException('You need to specify a filename under /storage/app/uploads/import/giacomo/');
        }
        
        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");

        $filePath = 'storage/app/uploads/import/giacomo/' . $fileName;
        $this->info(" Started importing GIACOMO DataSets from " . $filePath);

        $count = 0;

        $reader = ReaderFactory::create(Type::XLSX);
        $reader->open($filePath);

        if(!$total) {
            $total = 1000;
        }
        if($limit) {
            $total = min($total, $limit);
        }

        $bar->start($total);

        foreach ($reader->getSheetIterator() as $s => $sheet) {

            // stop at sheet 1 
            if($s > 1) {
                break;
            }

            foreach ($sheet->getRowIterator() as $row) {
                
                $count++;
                
                // skip the header rows 
                if($count > 1) {

                    $data = $this->prepareDataSetData($row);
                    dump($count-1, $data['title']);
                    ItemBaseModel::createItem($data, 'import');           
                    //$bar->advance();
                }

                if($limit && $count > $limit + 1) {
                    break;
                }
            }
        }
        
        $count = $count-1;
        $reader->close();
        $bar->finish();

        return $this->info(" Finished importing GIACOMO DataSets from " . $filePath . "\r\nTotal items processed: " . $count);
    }

    private function prepareDataSetData($row) 
    {

        $row[5] = trim(preg_replace('#[\n]+#', ', ', $row[5]));
        $topics = $this->cleanExplodedValues(explode(',', trim(str_replace(' ', '', $row[5]))));

        $row[6] = preg_replace('#[\n]+#', ', ', $row[6]);
        $topicsOther = $this->cleanExplodedValues(explode(',', trim(str_replace([' ', '.'], '', $row[6]))));

        $keywords = $this->cleanExplodedValues(preg_split('#[\n]+#i', $row[7]));

        $data = [
            'type' => 10,
            'title' => $row[0], 
            'year' => !empty(substr($row[3], 0, 4)) ? substr($row[3], 0, 4) : null, 
            'url' => $row[4],
            'abstract' => $row[1],
            'publisher_name' => $row[2],
            'topics' => $topics, 
            'topicsOther' => $topicsOther, 
            'keywords' => $keywords,
            'manual_submission' => 1, 
            'layer_1' => 1, 
        ];

        return $data;
    }

    protected function cleanExplodedValues($values = []) {
        $cleanValues = [];
        foreach($values as $k => $v) {
            $v = trim($v, " ,.;\t\n\r");
            if(!empty($v)) {
                $cleanValues[] = $v;
            }
        }
        return $cleanValues;
    }

}
