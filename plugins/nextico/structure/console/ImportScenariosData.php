<?php namespace Nextico\Structure\Console;

use October\Rain\Support\Facades\Config;
use October\Rain\Exception\ApplicationException;
use Box\Spout\Reader\ReaderFactory;
use Box\Spout\Common\Type;
use Illuminate\Console\Command;
use Symfony\Component\Console\Input\InputOption;
use Nextico\Elasticsearch\Classes\EsItems;

class ImportScenariosData extends Command
{
    /**
     * Instance of the ElasticSearch lib 
     * 
     *  @var object Instance of the elastic search custom library 
     */
    public $esItems;

    /**
     * Import Scenarios Data XLS files  
     * 
     * @var string The console command name.
     */
    protected $name = 'import-scenarios-data';

    /**
     * @var string The console command description.
     */
    protected $description = 'Import Scenarios Data XLS files';
    
    /**
     * Get the console command options.
     * @return array
     */
    protected function getOptions()
    {
        return [
            ['fileName', '-f', InputOption::VALUE_REQUIRED, 'The name of the XLSX file to import, without the extension'],
            ['limit', '-l', InputOption::VALUE_OPTIONAL, 'Limit the number of import to sync. Default: All', null],
            ['total', '-t', InputOption::VALUE_OPTIONAL, 'Manually specify the total number of rows', null],
            ['processKeys', '-p', InputOption::VALUE_OPTIONAL, 'Generate arrays with the keys for each type of data', false],
            ['debug', '-d', InputOption::VALUE_OPTIONAL, 'Just dump the data, don\'t import', false],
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
        $total = $this->option('total', null);

        // set to true to generate the scenarios config array from the various field values and multi-values 
        $processKeys = $this->option('processKeys', false);

        // debug the data
        $debug = $this->option('debug', false);

        if(empty($fileName)) {
            throw new ApplicationException('You need to specify a filename under /storage/app/uploads/import/scenarios/');
        }
        
        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");

        $filePath = 'storage/app/uploads/import/scenarios/' . $fileName;
        $this->info(" Started importing scenarios data from " . $filePath);

        $count = 0;

        $reader = ReaderFactory::create(Type::XLSX);
        $reader->open($filePath);

        if(!$total) {
            $total = 15664;
        }
        if($limit) {
            $total = min($total, $limit);
        }

        $bar->start($total);

        $scenariosData = []; 
        $config = [];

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

                    if($processKeys) {
                        $config['scenarios'][$data['scenario']] = $data['scenario'];
                        $config['waves'][$data['wave']] = $data['wave'];
                        $config['types'][$data['type']] = $data['type'];
                        $config['variables'][$data['variable']] = $data['variable'];
                        $config['expert_groups'][$data['expert_group']] = $data['expert_group'];

                        foreach($data['expert_experience'] as $v) {
                            $config['expert_experiences'][$v] = $v;
                        }
                        foreach($data['expert_academics'] as $v) {
                            $config['expert_academics'][$v] = $v;
                        }
                        foreach($data['expert_regions'] as $v) {
                            $config['expert_regions'][$v] = $v;
                        }

                        $config['expert_years_cats'][$data['expert_years_cat']] = $data['expert_years_cat'];
                        $config['panels'][$data['panel']] = $data['panel'];
                        $config['residence_in_eu_28s'][$data['residence_in_eu_28']] = $data['residence_in_eu_28'];
                    }
                    

                    $scenariosData[] = $data;    

                    if($limit && $count > $limit + 1) {
                        break;
                    }

                    $bar->advance();
                    
                }

                
            }
        }
        
        $count = $count-1;
        $reader->close();
        $bar->finish();

        if($processKeys) {
            $sortedConfig = [];
            foreach($config as $section => $sectionItems) {
                sort($sectionItems);
                $sortedConfig[$section] = array_combine(range(1, count($sectionItems)), $sectionItems);
                $this->moveValueLast($sortedConfig[$section], 'NA');
            }
            die(var_export($sortedConfig)); 
        }

        if($debug) {
            dump($scenariosData);
        }

        if(!empty($scenariosData)) {

            // update mappings for the answer_value field 
            $this->updateScenariosIndexMapping();

            $scenariosIndex = Config::get('nextico.structure::scenarios.scenariosESIndex', 'scenarios');
            $scenariosConfig = Config::get('nextico.structure::scenarios.dataStructure', []);
            $this->esItems = EsItems::instance($scenariosIndex, 'item');
            $esClient = $this->esItems->esClient;

            // check for uniquness 
            /*
            $uniqueIds = [];
            foreach($scenariosData as $x) {
                $x = $this->processRowData($scenariosConfig, $x);
                if(!isset($uniqueIds[$x['id']])) {
                    $uniqueIds[$x['id']] = 1;
                }
                else {
                    $uniqueIds[$x['id']]++;
                }
            }
            asort($uniqueIds); 
            dd($uniqueIds, count($uniqueIds));
            /**/
            
            $scenarioDataChunks = array_chunk($scenariosData, 1000, true);

            foreach($scenarioDataChunks as $scenarioDataChunk) {

                $bulkParams = [];
                foreach($scenarioDataChunk as $v) {
                    $v = $this->processRowData($scenariosConfig, $v);
                    
                    // skip empty values 
                    if(!empty($v['answer_value'])) {
                        $bulkParams['body'][] = [
                            'index' => [
                                '_index' => $scenariosIndex,
                                '_type' => 'item',
                                '_id' => $v['id'],
                            ]
                        ];
                    
                        $bulkParams['body'][] = $v;
                    }
                    if($debug) {
                        dd($bulkParams);
                    }
    
                }

                if(!empty($bulkParams)) {
                    $esClient->bulk($bulkParams);
                }

            }

        }

        return $this->info(" Finished importing scenarios data from " . $filePath . "\r\nTotal items processed: " . min($count, $total));
    }

    public function updateScenariosIndexMapping() 
    {
        $scenariosIndex = Config::get('nextico.structure::scenarios.scenariosESIndex', 'scenarios');

        if(empty($this->esItems)) {
            $this->esItems = EsItems::instance($scenariosIndex, 'item');
        }
        $esClient = $this->esItems->esClient;

        // update mappings for the answer_value field 
        $params = [
            'index' => $scenariosIndex,
            'type' => 'item',
            'body' => [
                'properties' => [
                    'answer_value' => [
                        // 'type' => 'text',
                        'type' => 'float',
                        //'fielddata' => true,
                    ],
                    'expert_id' => [
                        'type' => 'integer',
                    ],
                ],
            ],
        ];
        $esClient->indices()->putMapping($params);
    }

    /**
     * Iterate through the row data and assign corresponding numeric keys from the config 
     * so we store in the db the numeric keys and not the string values 
     */
    private function processRowData($scenariosConfig, $row) 
    {

        $config = [];
        foreach($scenariosConfig as $k => $v) {
            if(in_array($k, ['scenarios', 'waves', 'types', 'residence_in_eu_28'])) {
                foreach($v as $kk => $vv) {
                    $config[$k][$vv['source_key']] = $kk;
                }
            }
            else {
                $config[$k] = array_flip($v);
            }
            
        }

        $processedRow = [
            'answer_scenario' => isset($config['scenarios'][$row['scenario']]) ? $config['scenarios'][$row['scenario']] : 0,
            'answer_wave' => array_get($config, 'waves.' . $row['wave'], 0),
            'answer_type' => array_get($config, 'types.' . $row['type'], 0),
            'answer_variable' => array_get($config, 'variables.' . $row['variable'], 0),
            'answer_value' => $row['value'],
            'expert_id' => $row['expert_id'],
            'expert_group' => array_get($config, 'expert_groups.' . $row['expert_group'], 0),
        ];

        $processedRow['expert_experience'] = array_map(function($kk) use($config) {
            return array_get($config, 'expert_experiences.' . $kk, 0);
        }, $row['expert_experience']);

        $processedRow['expert_academics'] = array_map(function($kk) use($config) {
            return array_get($config, 'expert_academics.' . $kk, 0);
        }, $row['expert_academics']);

        $processedRow['expert_regions'] = array_map(function($kk) use($config) {
            return array_get($config, 'expert_regions.' . $kk, 0);
        }, $row['expert_regions']);

        $processedRow['expert_years'] = $row['expert_years'];
        $processedRow['expert_years_cat'] = array_get($config, 'years_cat.' . $row['expert_years_cat'], 0);
        $processedRow['panel'] = $row['panel'];

        $processedRow['residence_in_eu_28'] = array_get($config, 'residence_in_eu_28.' . $row['residence_in_eu_28'], 0);

        // generate a unique ID based on the combination of unique params 
        $processedRow['id'] = $this->buildScenarioUniqueId($processedRow);

        return $processedRow;
    }

    /**
     * Generate a unique ID for each scenario row based on the unique combination of parameters
     */
    public function buildScenarioUniqueId($row) 
    {
        $parts = [
            $row['expert_id'],
            $row['answer_scenario'],
            $row['answer_wave'],
            $row['answer_type'],
            $row['answer_variable'],
        ];
        $id = implode('_', $parts);   

        return $id;
    }

    private function prepareDataSetData($row) 
    {
        $data = [
            'scenario' => trim(str_replace(["\r", "\n"], "", $row[3])),
            'wave' => trim($row[11]), 
            'type' => trim($row[1]),
            'variable' => trim($row[2]), 
            'value' => trim($row[12]), 
            'expert_id' => trim($row[13]), 
            //'expert_country' => trim($row[3]),
            'expert_group' => trim($row[4]),
            'expert_experience' => $this->cleanExplodedValues(explode(',', $row[5])),
            'expert_academics' => $this->cleanExplodedValues(explode(',', $row[6])),
            'expert_regions' => $this->cleanExplodedValues(explode(',', $row[7])),
            'expert_years' => $row[8] == 'NA' || empty($row[8]) ? -1 : intval($row[8]), 
            'expert_years_cat' => $row[9] == 'NA' ? -1 : $row[9], 
            'panel' => $row[10], 
            'residence_in_eu_28' => $row[14], 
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

    protected function moveValueLast(&$array, $value) 
    {
        $index = array_search($value, $array);
        if($index !== false) {
            unset($array[$index]);
            $array[] = $value;
        }
    }

}
