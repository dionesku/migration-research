<?php namespace Nextico\Structure\Console;

use DB;
use ApplicationException;
use Box\Spout\Reader\ReaderFactory;
use Box\Spout\Common\Type;
use Illuminate\Console\Command;
use Nextico\Structure\Models\ItemBase as ItemBaseModel;
use October\Rain\Database\Collection;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;




class ImportCordis extends Command
{
    
    public $filters = [
        'ABI',
        'AER',
        'AGR',
        'AUT',
        'BIF',
        'BIO',
        'CCC',
        'CLC',
        'CON',
        'EAR',
        'ELM',
        'ENV',
        'EST',
        'ESV',
        'FFU',
        'FIS',
        'FOO',
        'FOR',
        'FUS',
        'HFC',
        'IBI',
        'ICT',
        'IND',
        'IPR',
        'LIF',
        'MAT',
        'MBI',
        'MED',
        'MET',
        'MST',
        'NNT',
        'OET',
        'OTH',
        'PSE',
        'RAD',
        'ROB',
        'RSE',
        'RWA',
        'SAF',
        'SEA',
        'SPA',
        'TEC',
        'TEL',
        'VAS',
        'WAS',
    ];

    public $excluded = [];
    
    /**
     * Import CORDIS projects from xlsx files 
     * 
     * @var string The console command name.
     */
    protected $name = 'import-cordis';

    /**
     * @var string The console command description.
     */
    protected $description = 'Import CORDIS projects from XSLX files';
    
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
            throw new ApplicationException('You need to specify a filename under /storage/app/uploads/import/cordis/');
        }
        
        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");
        

        $filePath = 'storage/app/uploads/import/cordis/' . $fileName;
        $this->info(" Started importing CORDIS projects from " . $filePath);

        $count = 0;
        $numRows = 0;

        $reader = ReaderFactory::create(Type::XLSX);
        $reader->open($filePath);

        if(!$total) {
            $total = 30000;
        }
        if($limit) {
            $total = min($total, $limit);
        }

        $bar->start($total);

        $rawData = [];

        // how many items to bulk insert at a time 
        $chunkSize = 100; 
        $chunkCount = 0;

        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                
                $count++;
                
                // skip the header rows 
                if($count > 2) {

                    $data = $this->prepareProjectData($row);

                    if(!empty($data)) {
                        $rawData[] = $data;
                        $chunkCount++;
                    }

                    // if we hit chunk sise, bulk insert the data and reset the rawData array and chunkCount
                    if($chunkCount == $chunkSize) {
                        if(!$simulate) {
                            $this->insertBulkProjects($rawData);
                        }
                        $rawData = [];
                        $chunkCount = 0;
                    }

                    $bar->advance();
                }

                if($limit && $count > $limit + 1) {
                    break;
                }
                
            }
        }

        // do a final insert of rawData that didn't reach the count of chunkSize 
        if(!empty($rawData) && !$simulate) {
            $this->insertBulkProjects($rawData);
        }
        
        $count = $count-2;
        
        $reader->close();

        $bar->finish();

        if(!empty($this->excluded)) {
            //dd('Excluded:', $this->excluded);
        }

        return $this->info(" Finished importing CORDIS projects from " . $filePath . "\r\nTotal items processed: " . $count . "\r\nExcluded: " . count($this->excluded));

        return false;
    }

    private function prepareProjectData($row) 
    {
        foreach($this->filters as $v) {
            if(strpos($row['14'], $v) !== false) {
                $row['matched_filter'] = $v;
                $this->excluded[] = $row;
                return false;
            }
        }

        $data = [
            'type' => 9,
            'project_id' => $row[1], 
            'project_acronym' => $row[2], 
            'title' => $row[7], 
            'year' => !empty(substr($row[8], 0, 4)) ? substr($row[8], 0, 4) : null, 
            'end_year' => !empty(substr($row[9], 0, 4)) ? substr($row[9], 0, 4) : null, 
            'url' => $row[10],
            'abstract' => $row[11],

            'funding_organisation_funding_scheme' => $row[14],
            'publisher_name' => $row[16],
            'publisher_country' => $row[17],
            'publisher_id' => null,
            
        ];

        return $data;
    }

    private function insertBulkProjects($items) 
    {

        $insertString = '';
        $values = [];

        if(!empty($items)) {

            DB::connection()->enableQueryLog();

            // extract organisations and projects
            $organisations = [];
            $projects = [];
            $organisationsInsertString = '';

            // store here the combinations, in order to search for them and see if we find any 
            $organisationsNamesAndCountries = [];

            foreach($items as $k => $item) {
                $organisations[$k] = [
                    'type' => 2, 
                    'organisation_name' => $item['publisher_name'], 
                    'country' => $item['publisher_country'], 
                    'organisation_scheme' => $item['funding_organisation_funding_scheme'], 
                ];

                $nkey = $item['publisher_name'] . '_-_' . $item['publisher_country'];
                $nkey = str_replace('"', '', $nkey);
                $organisationsNamesAndCountries[$k] = $nkey;
            }

            // check for existing/new organistations and insert only the new ones, then get back the full array 
            $existingOrganisations = DB::table('nextico_structure_entities')->select('id', 'organisation_name', 'country')
                ->whereRaw('`type` = 2 AND CONCAT_WS("_-_", organisation_name, country) IN ("' . implode('", "', $organisationsNamesAndCountries) . '")')
                ->get();

            //$queries = DB::getQueryLog();

            $organisationsFiltered = (new Collection($organisations))->filter(function($item) use($existingOrganisations) {
                $existingItem = $existingOrganisations->where('organisation_name', $item['organisation_name'])->where('country', $item['country'])->first();
                return empty($existingItem);
            });

            if(count($organisationsFiltered)) {
                $organisationsInsertString = str_repeat('(' . implode(', ', array_fill(0, 4, '?')) . '), ', count($organisationsFiltered));
                $organisationsInsertString = rtrim($organisationsInsertString, ", ");

                //dd('INSERT INTO nextico_structure_entities (`type`, `organisation_name`, `country`, `organisation_scheme`) VALUES ' . $organisationsInsertString); 

                try {
                    DB::insert('INSERT INTO nextico_structure_entities (`type`, `organisation_name`, `country`, `organisation_scheme`) VALUES ' . $organisationsInsertString , $organisationsFiltered->flatten()->toArray());
    
                } catch (\Exception $e) {
                    throw new ApplicationException($e->getMessage());
                }

                $existingOrganisations = DB::table('nextico_structure_entities')->select('id', 'organisation_name', 'country')
                        ->whereRaw('`type` = 2 AND CONCAT_WS("_-_", organisation_name, country) IN ("' . implode('", "', $organisationsNamesAndCountries) . '")')
                        ->get();
                
            }

            // insert the new projects 
            foreach($items as $k => $item) {
                $projectId = $item['project_id'];

                $organisation = $existingOrganisations->where('organisation_name', $item['publisher_name'])->where('country', $item['publisher_country'])->first();
                if(empty($organisation)) {
                    $organisationId = null;
                }
                else {
                    $organisationId = $organisation->id;
                }

                $projects[$projectId] = [
                    'type' => 9,
                    'project_id' => $item['project_id'], 
                    'project_acronym' => $item['project_acronym'], 
                    'title' => $item['title'], 
                    'year' => $item['year'],
                    'end_year' => $item['end_year'], 
                    'url' => $item['url'],
                    'abstract' => $item['abstract'], 
                    'publisher_id' => $organisationId,
                    'funding_organisation_id' => $organisationId,
                ];

            }


            // check for existing/new projects and insert only the new ones, then get back the full array
            $existingProjects = DB::table('nextico_structure_items')->select('id', 'project_id')
                ->where('type', 9)
                ->whereIn('project_id', array_keys($projects))
                ->get()
                ->pluck('id', 'project_id')
                ->toArray();

            $newProjects = array_diff_key($projects, $existingProjects);

            if(!empty($newProjects)) {
                $projectsInsertString = str_repeat('(' . implode(', ', array_fill(0, 10, '?')) . '), ', count($newProjects));
                $projectsInsertString = rtrim($projectsInsertString, ", ");

                try {
                    DB::insert('INSERT INTO nextico_structure_items (`type`, `project_id`, `project_acronym`, `title`, `year`, `end_year`, `url`, `abstract`, `publisher_id`, `funding_organisation_id`) VALUES ' . $projectsInsertString , (new Collection($newProjects))->flatten()->toArray());
    
                } catch (\Exception $e) {
                    throw new ApplicationException($e->getMessage());
                }
            }

        }
    }


}
