<?php

namespace Nextico\Crawler\Console;

use Illuminate\Console\Command;
use Symfony\Component\Console\Input\InputOption;
use Nextico\Structure\Classes\Search as SearchClass;
use Nextico\Structure\Models\ItemBase as ItemBaseModel;
use Illuminate\Support\Facades\Cache;
use October\Rain\Exception\ApplicationException;
use Nextico\Crawler\Classes\BulkDoiImporter;
use Nextico\Crawler\Models\DoiFile;

class ImportItemsFromBulkDois extends Command
{
    /**
     * @var string The console command name.
     */
    protected $name = 'import-items-from-bulk-dois';

    /**
     * @var string The console command description.
     */
    protected $description = 'Gets a list of DOIs from a CSV file, looks for each DOI in the items table, if not found tries to use the external APIs to find the corresponding item and import them';

    /**
     * Get the console command options.
     * @return array
     */
    protected function getOptions()
    {
        return [
            ['fileId', '-f', InputOption::VALUE_REQUIRED, 'The ID of the DOI file from Crawler > DOI Files'],
            ['limit', '-l', InputOption::VALUE_OPTIONAL, 'Limit the number of import to sync. Default: All', null],
        ];
    }

    /**
     * Execute the console command.
     * @return void
     */
    public function handle()
    {

        // trace_log('Started importing Bulk DOIs items');
        $this->info(" Started importing Bulk DOIs items ");

        $fileId = $this->option('fileId');
        $limit = $this->option('limit', null);

        $results = [];

        if(empty($fileId)) {
            $fileIds = DoiFile::whereNull('import_status')
                ->orWhere('import_status', 0)
                ->get()->pluck('id')->toArray();

            foreach($fileIds as $fileId) {
                $results[$fileId] = $this->handleSingleDoiFile($fileId, $limit);
            }
        }
        else {
            $results[$fileId] = $this->handleSingleDoiFile($fileId, $limit);
        }
        
        if(!empty($results)) {
            $this->call('sync-items-from-db', ['--sourceType' => 9]);

            // only send the emails if we have any results 
            // and only after the ElasticSearch data was processed, so the item links actually work 
            $bulkDoiImporter = new BulkDoiImporter();
            foreach($results as $resultSet) {
                $bulkDoiImporter->sendBulkDoiImportReportByEmail([
                    'doiFile' => $resultSet['doiFile'], 
                ]);
            }
            
        }
    }

    public function handleSingleDoiFile($fileId, $limit = null) 
    {
        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");
        $bar->start();

        if (empty($fileId)) {
            throw new ApplicationException('You need to specify an existing file ID.');
        }
        
        $this->info(" Started importing Bulk DOIs items from DOI File " . $fileId);
        
        $bulkDoiImporter = new BulkDoiImporter();
        $data = $bulkDoiImporter->importItemsFromDoiFile($fileId, $limit, $bar);

        $bar->finish();

        return $data;
    }

}
