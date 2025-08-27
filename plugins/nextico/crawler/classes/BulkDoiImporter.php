<?php

namespace Nextico\Crawler\Classes;

use Box\Spout\Reader\ReaderFactory;
use Box\Spout\Common\Type;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;
use Nextico\Crawler\Models\DoiFile;
use Nextico\Crawler\Models\DoiFileItem;
use Nextico\Structure\Classes\Search as SearchClass;
use Nextico\Structure\Models\ItemBase as ItemBaseModel;
use Maatwebsite\Excel\Facades\Excel;
use Nextico\Structure\Classes\BulkDoisItemsExport;
use Backend\Models\BrandSetting;
use Nextico\Structure\Models\ItemLog;
use System\Models\MailSetting;

class BulkDoiImporter
{

    public function sendBulkDoiImportReportByEmail($data) 
    {
        try {
            $senderEmail = MailSetting::get('sender_email');
            $senderName = MailSetting::get('sender_name');
            $doiFile = $data['doiFile'];
            $user = null;
            $emailReceivers = Config::get('nextico.crawler::crawl_report_email_receivers', []);
            
            if($doiFile->backend_user_id) {
                $user = $doiFile->backendUser;
            }
            elseif($doiFile->front_user_id) {
                $user = $doiFile->frontendUser;
            }

            if($user && $user->email) {
                $emailReceivers[] = [
                    'email' => $user->email, 
                    // for backend users we have first_name and last_name while for front we have name (and surname)
                    'name' => $user->first_name ? $user->first_name . ' ' . $user->last_name : $user->name, 
                ];
            }

            foreach($emailReceivers as $receiver) {

                $data['receiver'] = $receiver;
                Mail::send('nextico.crawler::mail.bulk-doi-import-report', $data, function($message) use($receiver, $senderEmail, $senderName) {
                    $message->from($senderEmail , $senderName ? $senderName : $senderEmail );
                    $message->to($receiver['email'], array_get($receiver, 'name', $receiver['email']));
                });
            }

        } catch (\Throwable $th) {
            trace_log($th);
        }
        
    }

    public function importItemsFromDoiFile($fileId, $limit = null, &$bar = null) 
    {

        // trace_log(" Started importing Bulk DOIs items from DOI File " . $fileId);

        $doiFile = DoiFile::find($fileId); 
        $dataRows = [];

        if(empty($doiFile) || empty($doiFile->doisFile)) {
            trace_log('DOIs file ID ' . $fileId . ' not found!');
            return [];
        }

        $filepathData = pathinfo($doiFile->doisFile->getLocalPath());
        $exportPath = str_replace(base_path('storage/app') . '/', '', $filepathData['dirname'] . '/' . $filepathData['filename'] . '-' . date('Y-m-d_His') . '.xlsx');

        if($doiFile->import_status > 0) {
            $msg = 'Skipping import for DOIs file ID ' . $fileId . ' at ' . date('Y-m-d H:i:s') . '! File already processed!';
            trace_log($msg);

            $doiFile->import_log = $msg;
            $doiFile->save();
            return [];
        }

        // set import status "1: in progress" 
        $doiFile->import_status = 1;
        $doiFile->save();

        try {
            $fileDataRows = $this->readDoisFromFile($fileId);
            $count = 0;
            $countExistingItems = 0;
            $countNewItems = 0;
            $countDoisNotFound = 0;

            foreach ($fileDataRows as $doiCode => $originalRow) {

                $count++;

                $row = [];

                // add the row ID at the beginning
                $row[0] = $count; 
                $row[1] = $doiCode;

                // search by DOI 
                $doiCode = preg_replace('#(https?://|)doi\.org/#i', '', $doiCode);
                $item = $this->importItemFromDoi($doiCode);

                $row[2] = array_get($item, 'id', '');
                $row[4] = array_get($item, 'new_item', '');
                $row[3] = array_get($item, 'url', '');

                // if we found an item for this doi 
                if($row[2]) {
                    if($row[4]) {
                        $countNewItems++;
                    }
                    else {
                        $countExistingItems++;
                    }
                } 
                else {
                    $countDoisNotFound++;
                }

                $dataRows[$doiCode] = $row;

                $doiFileItem = DoiFileItem::where('doi_file_id', $doiFile->id)
                    ->where('doi', $row[1])->first();

                if(empty($doiFileItem)) {
                    $doiFileItem = new DoiFileItem;
                    $doiFileItem->fill([
                        'doi_file_id' => $doiFile->id, 
                        'item_id' => $row[2],
                        'doi' => $row[1],
                        'created_at' => Carbon::now(),
                        'new_item' => $row[4],
                    ]);
                    $doiFileItem->save();
                }

                // associate the item with the user who submitted the DOI list 
                // used on My Submissions page 
                if(!empty($item) && $itemId = array_get($item, 'id')) {
                    $itemModel = ItemBaseModel::find($itemId)->toArray();
                    $itemLogData = [
                        'item_id' => array_get($itemModel, 'id', ''),
                        'user_id' => $doiFile->front_user_id,
                        'backend_user_id' => $doiFile->backend_user_id,
                        'item_data' => $itemModel,
                        'type_id' => array_get($itemModel, 'type'),
                    ];
            
                    ItemLog::create($itemLogData);
                }
                
                $bar && $bar->advance();

                if($limit && $count > $limit - 1) {
                    break;
                }
            }


            // export data to file 
            Excel::store(new BulkDoisItemsExport($dataRows), $exportPath);

            $doiFile->number_of_dois = count($dataRows);
            $doiFile->existing_items = $countExistingItems;
            $doiFile->new_items = $countNewItems;
            $doiFile->dois_not_found = $countDoisNotFound;
            $doiFile->imported_at = Carbon::now();
            $doiFile->import_status = 2; // import successfull
            $doiFile->export_path = 'storage/app/' . $exportPath;

            $importLog = is_array($doiFile->import_log) ? $doiFile->import_log : [];
            $importLog[] = 'Import successful at ' . date('Y-m-d H:i:s');
            $doiFile->import_log = $importLog;

            $doiFile->save(); 

        } catch (\Throwable $th) {
            trace_log($th);

            try {
                $doiFile->import_status = 3; // import error
                $importLog = $doiFile->import_log;
                $importLog[] = $th->getMessage();
                $doiFile->import_log = $importLog;
                $doiFile->save();
            } catch (\Throwable $th) {
                trace_log($th);
            }
        }

        trace_log(" Finished importing Bulk DOIs items from DOI File " . $fileId . '! DOIs processed: ' . count($dataRows));

        return compact('dataRows', 'doiFile');
    } 

    public function readDoisFromFile($fileId) 
    {


        $dataRows = [];

        $doiFile = DoiFile::find($fileId);

        if(empty($doiFile)) {
            $msg = 'DOI file import error! DOI File ' . $fileId . ' not found in DB!';
            trace_log($msg);
            return [];
        }

        $file = $doiFile->doisFile;
        $filePath = $doiFile->doisFile->getLocalPath();

        if(!is_file($filePath)) {
            $msg = 'DOI file import error! DOI File ' . $filePath . ' not found on the server!';
            trace_log($msg);
            return [];
        }

        $ext = $file->getExtension();

        if(strtolower($ext) !== 'csv') {
            $msg = 'DOI file import error! DOI File ' . $filePath . ' must be a CSV file with a single DOI column!';
            trace_log($msg);
            return [];
        }

        $reader = ReaderFactory::create(Type::CSV);
        $reader->open($filePath);

        foreach ($reader->getSheetIterator() as $s => $sheet) {

            // stop at sheet 1 
            if($s > 1) {
                break;
            }

            foreach ($sheet->getRowIterator() as $originalRow) {
                
                $doiCode = trim(array_get($originalRow, 0));

                if(empty($doiCode) || isset($dataRows[$doiCode])) {
                    continue;
                }

                $dataRows[$doiCode] = [$doiCode];
            }
        }

        $reader->close();

        return $dataRows;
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
                if(!$item->layer_1 || !$item->manual_submission || $item->source_type != 9) {
                    $item->layer_1 = 1; 
                    $item->manual_submission = 1;
                    $item->source_type = 9;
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
                    $apisItemDataArray['source_type'] = 9;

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
                'new_item' => $item->created_at > date('Y-m-d H:i:00') || $newItem ? 1 : 0,
            ];
        }
        return $data;
    }
}
