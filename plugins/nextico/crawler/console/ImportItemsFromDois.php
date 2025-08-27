<?php

namespace Nextico\Crawler\Console;

use Illuminate\Console\Command;
use Symfony\Component\Console\Input\InputOption;
use Nextico\Structure\Classes\Search as SearchClass;
use Nextico\Structure\Models\ItemBase as ItemBaseModel;
use Illuminate\Support\Facades\Cache;
use October\Rain\Exception\ApplicationException;
use Box\Spout\Reader\ReaderFactory;
use Box\Spout\Common\Type;
use Maatwebsite\Excel\Facades\Excel;
use Nextico\Structure\Classes\DoisItemsExport;

class ImportItemsFromDois extends Command
{
    /**
     * @var string The console command name.
     */
    protected $name = 'import-items-from-dois';

    /**
     * @var string The console command description.
     */
    protected $description = 'Looks for DOI in the items table, if not found tries to use the external APIs to find the corresponding items and import it';

    /**
     * Get the console command options.
     * @return array
     */
    protected function getOptions()
    {
        return [
            ['fileName', '-f', InputOption::VALUE_REQUIRED, 'The name of the XLSX file to import, without the extension'],
            ['limit', '-l', InputOption::VALUE_OPTIONAL, 'Limit the number of import to sync. Default: All', null],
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

        if (empty($fileName)) {
            throw new ApplicationException('You need to specify a filename under /storage/app/uploads/import/dois/');
        }

        $storePath = 'uploads/import/dois/';
        $filePath = 'storage/app/' . $storePath . $fileName;
        
        $this->info(" Started importing DOIs items from " . $filePath);

        $items = [];
        $count = 0;
        $fromUpdatedAt = date('Y-m-d H:i:s');

        $reader = ReaderFactory::create(Type::XLSX);
        $reader->open($filePath);

        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");
        $bar->start();

        /**
         * Manual setup for testing
         *
        $dois = [
            'doi.org/10.1016/j.geoforum.2014.10.017', // local database 
            'doi.org/10.1080/15562948.2018.1468048', // in local db 
            '10.1093/OBO/9780199874002-0141',

            'doi.org/10.1257/pol.3.4.148',
            'doi.org/10.11120/elss.2014.00028',

            'doi.org/10.1016/s0140-6736(78)92407-8',
            'doi.org/10.1177/0894439316666262',

            'doi.org/10.1016/j.jhealeco.2009.02.007',
            'doi.org/10.1017/CBO9781139381635',

            'doi.org/10.1111/j.1468-0297.2008.02134.x',
            'doi.org/10.1108/IJM-12-2014-0261',
        ];

        foreach ($dois as $doiCode) {
            $doiCode = preg_replace('#(https?://|)doi\.org/#i', '', $doiCode);
            $items[$doiCode] = $this->importItemFromDoi($doiCode);
            $bar->advance();
        }
        /** */

        $dataRows = [];

        foreach ($reader->getSheetIterator() as $s => $sheet) {

            // stop at sheet 1 
            if($s > 1) {
                break;
            }

            foreach ($sheet->getRowIterator() as $row) {
                
                $count++;
                
                // skip the header rows 
                if($count > 1) {

                    // add the row ID at the beginning
                    $row[0] = $count; 

                    $doiCode = array_get($row, 3);
                    // search by DOI 
                    if(!empty($doiCode)) {
                        $doiCode = preg_replace('#(https?://|)doi\.org/#i', '', $doiCode);
                        $item = $this->importItemFromDoi($doiCode);
                        $items[$doiCode] = $item;

                        $row[4] = array_get($item, 'id', '');
                        $row[5] = array_get($item, 'url', '');
                        $row[6] = array_get($item, 'new_item', '');
                        $row[7] = 1;
                    } 
                    // search by bibliographic info 
                    elseif(!empty($row[1])) {

                        $item = $this->importItemFromBibliographicInfo($row[1]);
                        $items[$row[1]] = $item;

                        $row[3] = array_get($item, 'doi', '');
                        $row[4] = array_get($item, 'id', '');
                        $row[5] = array_get($item, 'url', '');
                        $row[6] = array_get($item, 'new_item', '');
                        $row[7] = 0;
                    }
                    else {
                        $row[4] = '';
                        $row[5] = '';
                        $row[6] = '';
                        $row[7] = '';
                    }

                    $dataRows[] = $row;
                    $bar->advance();
                }

                if($limit && $count > $limit - 1) {
                    break;
                }
            }
        }

        // dd($dataRows); 

        $reader->close();

        // export data to file 
        $exportPath = $storePath . str_replace(['.xlsx', '.xls'], '', $fileName) . '-' . date('Y-m-d_His') . '.xlsx';
        Excel::store(new DoisItemsExport($dataRows), $exportPath);

        $bar->finish();

        $this->info(" Finished  importing items from DOIs. \r\nFile exported to /storage/app/" . $exportPath );

        // $this->info(" Started copying items to ElasticSearch ");
        // $this->call('sync-items-from-db', ['--sourceType' => 8]);
        // $this->info(" Finished copying items to ElasticSearch ");
    }

    public function importItemFromDoi($doiCode)
    {
        $doiCode = preg_replace('#(https?://|)doi\.org/#i', '', $doiCode);
        $cacheKey = $doiCode;

        $item = [];

        $apisItemDataArray = [];

        try {
            // check for the item in db
            $item = ItemBaseModel::where('doi', $doiCode)->first();

            if(!empty($item)) {
                if(!$item->layer_1 || !$item->manual_submission || $item->source_type != 8) {
                    $item->layer_1 = 1; 
                    $item->manual_submission = 1;
                    $item->source_type = 8;
                    $item->save();
                }
                $item = $this->extractItemInfo($item, 0);
            }
            else {

                $searchClass = new SearchClass;

                // cache for 14 days 
                $apisItemDataArray = Cache::remember($cacheKey, 14*86400, function() use($searchClass, $doiCode) {
                    return $searchClass->getItemDataByDoi($doiCode, ['crossref', 'scopus', 'unpaywall', 'wos']);
                });

                if(!empty($apisItemDataArray)) {
                    $apisItemDataArray['layer_1'] = 1;
                    $apisItemDataArray['manual_submission'] = 1;

                    // import from APIs based on DOI 
                    $apisItemDataArray['source_type'] = 8;

                    unset($apisItemDataArray['parent_data_isbn']);

                    $item = ItemBaseModel::createItem($apisItemDataArray, 'import');
                    $item = $this->extractItemInfo($item, 1);
                }
            }
        } catch (\Throwable $th) {
            traceLog($th);
            print '<pre>' . print_r($apisItemDataArray, true) . '</pre>';
        }

        return $item;
    }

    public function importItemFromBibliographicInfo($bibliographicInfo = '')
    {
        $cacheKey = $bibliographicInfo;

        $item = [];
        $apisItemDataArray = [];

        try {
            $searchClass = new SearchClass;

            // cache for 14 days 
            $apisItemDataArray = Cache::remember($cacheKey, 14*86400, function() use($searchClass, $bibliographicInfo) {
                return $searchClass->getItemDataByBibliography($bibliographicInfo);
            });

            if(!empty($apisItemDataArray)) {
                $apisItemDataArray['layer_1'] = 1;
                $apisItemDataArray['manual_submission'] = 1;

                // import from APIs based on Bibliographic info 
                // eg. Alba, R., & Nee, V. (1997). Rethinking assimilation theory for a new era of immigration. International migration review, 31(4), 826-874.
                $apisItemDataArray['source_type'] = 9; 

                unset($apisItemDataArray['parent_data_isbn']);

                // check for the item in db
                $doiCode = array_get($apisItemDataArray, 'doi');
                if(!empty($doiCode)) {
                    $item = ItemBaseModel::where('doi', $doiCode)->first();

                    if(!empty($item)) {
                        if(!$item->layer_1 || !$item->manual_submission || $item->source_type != 9) {
                            $item->layer_1 = 1; 
                            $item->manual_submission = 1;
                            $item->source_type = 9;
                            $item->save();
                        }
                        $item = $this->extractItemInfo($item, 0);
                    }
                }
                
                // if we haven't found the item in the database, create a new one with the found data 
                if(empty($item)) {
                    $item = ItemBaseModel::createItem($apisItemDataArray, 'import');
                    $item = $this->extractItemInfo($item, 1);
                }
            }
        } catch (\Throwable $th) {
            traceLog($th);
            print '<pre>' . print_r($apisItemDataArray, true) . '</pre>';
        }

        return $item;
    }

    function extractItemInfo($item, $newItem = 1)
    {
        $data = [];

        if (!empty($item)) {
            $data = [
                'id' => $item->id,
                'doi' => $item->doi,
                'title' => $item->title,
                'url' => url('item', ['slug' => str_slug($item->title), 'id' => $item->id]),
                'created_at' => $item->created_at,
                'new_item' => $item->created_at > date('Y-m-d 00:00:00') || $newItem ? 1 : 0,
            ];
        }
        return $data;
    }
}
