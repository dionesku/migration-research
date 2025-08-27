<?php namespace Nextico\Structure\Console;

use Illuminate\Console\Command;
use Nextico\Elasticsearch\Classes\EsItems;
use October\Rain\Support\Facades\Config;
use Symfony\Component\Console\Input\InputOption;
use Nextico\Structure\Classes\Utils;

class FixEncodings extends Command
{
    
    /**
     * Replace unicode characters with UTF8  
     * 
     * @var string The console command name.
     */
    protected $name = 'fix-encodings';

    /**
     * @var string The console command description.
     */
    protected $description = 'Replace unicode characters with UTF8 ';
    
    /**
     * Get the console command options.
     * @return array
     */
    protected function getOptions()
    {
        return [
            ['googleJsonUrl', '-g', InputOption::VALUE_OPTIONAL, 'URL of the shared Google Sheet JSON', 'https://spreadsheets.google.com/feeds/list/1Pv5H63xCYTZROga1xOD0srkKR9U0aOUTK0fboYQ9cd0/1/public/values?alt=json'],

            ['createMissingUserAccounts', '-c', InputOption::VALUE_OPTIONAL, 'Create user accounts for the IMISCOE profiles that don\'t have a user associated', false],
        ];
    }

    /**
     * Execute the console command.
     * @return void
     */
    public function handle()
    {        
                
        $this->info(" Started syncing the IMISCOE Experts list "); 

        // find and fix meta_data encodings 
        $esItemsBulkIndex = Config::get('nextico.structure::current_items_bulk_index_name');
        $esItemsBulkType = Config::get('nextico.structure::current_items_type_name');

        $esItemsBulk = EsItems::instance($esItemsBulkIndex, $esItemsBulkType);

        $searchParams = [
            'index' => $esItemsBulkIndex, 
            'type' => $esItemsBulkType, 
            'body' => [
                'from' => 0, 
                'size' => 10000, 
                'track_scores' => false, 
                '_source' => [
                    'meta_data', // retrieve only the meta_data field 
                ],
                'query' => [
                    'bool' => [
                        'must' => [
                            [
                                'exists' => [
                                    'field' => 'meta_data'
                                ],
                            ],
                        ],
                        // 'should' => [
                        //     [
                        //         'query_string' => [
                        //             'default_operator' => 'AND',
                        //             'fields' => [
                        //                 'meta_data'
                        //             ],
                        //             'query' => 'id:473121'
                        //         ],
                        //     ],
                        // ],
                        // 'minimum_should_match' => 1,
                    ],
                ],
            ],
        ];
        

        $bulkItems = $esItemsBulk->esClient->search($searchParams);

        foreach($bulkItems['hits']['hits'] as $bulkItem) {

            $item = $bulkItem['_source'];
            $item['meta_data'] = json_encode(json_decode($item['meta_data'], true), JSON_UNESCAPED_UNICODE);

            $bulkParams['body'][] = [
                'update' => [
                    '_index' => $esItemsBulkIndex,
                    '_type' => $esItemsBulkType,
                    '_id' => $bulkItem['_id'],
                ]
            ];
        
            $bulkParams['body'][] = [
                'doc' => $item, 
            ];
        }
         
        $responses = $esItemsBulk->esClient->bulk($bulkParams);

        dd($responses);

        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");


        return $this->info(" Finished syncing the IMISCOE Experts list");
    }

}
