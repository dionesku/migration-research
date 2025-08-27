<?php namespace Nextico\Structure\Classes;

use Config;
use DB;
use GuzzleHttp\Client;
use GuzzleHttp\Promise;
use Schema;
use Nextico\Elasticsearch\Classes\EsItems;

class Wos
{

    protected $wosApiClientId;
    protected $wosApiClientSecret;

    public function __construct() 
    {
        $this->wosApiClientId = Config::get('nextico.structure::wos.wos_api_client_id');
        $this->wosApiClientSecret = Config::get('nextico.structure::wos.wos_api_client_secret');
    }

    public function updateWosCitationsCount($limit = null, $skip = 0, &$bar = null) 
    {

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

        $baseQuery = DB::table('nextico_structure_items')->whereNotNull('doi')
            ->where('doi', '<>', '')
            ->where('layer_1', '1')
            ->where('wos_citations_last_updated')
            ->select('id', 'type', 'doi', 'wos_id', 'layer_1', 'wos_citations_count', 'wos_citations_last_updated');

        $total = $baseQuery->count();    
        $loop = 0;
        $chunkSize = 50;
        $skip = intval($skip);


        if($limit > 0) {
            $total = min($total, $limit);
        }
        $total -= $skip;

        $bar && $bar->start($total);

        $chunkSize = min($chunkSize, $total);

        $loops = ceil($total / $chunkSize);

        for($loop=0; $loop<$loops; $loop++) { 

            if($loop == 0) {
                $offset = $skip + $loop * $chunkSize;
            }
            else {
                $offset = $loop * $chunkSize;
            }

            $items = $baseQuery->skip($offset)
                ->take($chunkSize)
                ->orderBy('id')
                ->get()
                ->keyBy('id')
                ->toArray();

            $data = $this->getWosCitationsCount($items);
            
            if(!empty($data['dbItems'])) {
                $sql = 'INSERT INTO nextico_structure_items (`id`, `type`, `wos_id`, `wos_citations_count`, `wos_citations_last_updated`) VALUES ' . implode(', ', $data['insertPlaceholders']) . ' ' .  
                        'ON DUPLICATE KEY UPDATE ' . 
                            'wos_id = IF(wos_id IS NULL, VALUES(wos_id), NULL), wos_citations_count = VALUES(wos_citations_count), wos_citations_last_updated = VALUES(wos_citations_last_updated), type = VALUES(type) ';

                
                            
                if(DB::statement($sql, $data['dbValues'])) {
                    trace_log('Updated WoS citations count: ' . json_encode($data['dbValues'], JSON_PRETTY_PRINT));
                    $bar && $bar->advance($chunkSize);
                }
                else {
                    trace_log('ERROR updating WoS citations count: ' . json_encode($data['dbValues'], JSON_PRETTY_PRINT));
                }

            }
        }

        // ADD BACK THE UNIQUE INDEX 
        Schema::table('nextico_structure_items', function($table)
        {
            $table->unique('wos_id', 'wos_id_unique');
        });

        $bar && $bar->finish();
                
    }

    protected function getWosCitationsCount($items = []) 
    {
        $dbItems = [];
        $dbValues = [];
        $insertPlaceholders = [];

        if(!empty($items)) {

            $client = new Client([
                'timeout'  => 60.0,
            ]);

            $requestDoiMap = [];

            foreach($items as $itemId => $item) {
                $requestDoiMap[] = '<map name="cite_' . $itemId . '">
                    <val name="doi">' . $item->doi . '</val>
                </map>';
            }

            $requestDoiMapString = implode("\n", $requestDoiMap);

            $guzzleCallOptions = [
                'body' => '<?xml version="1.0" encoding="UTF-8" ?>
                <request xmlns="http://www.isinet.com/xrpc42" src="app.id=API Demo">
                <fn name="LinksAMR.retrieve">
                    <list>
                    <map>   
                        <val name="username">' . $this->wosApiClientId . '</val>       
                        <val name="password">' . $this->wosApiClientSecret . '</val>            
                    </map>
                    <map>
                        <list name="WOS">
                        <val>timesCited</val>
                        <val>ut</val>
                        <val>doi</val>
                        </list>
                    </map>
                    <map>' . $requestDoiMapString . '</map> 
                    </list>
                </fn>
                </request>'
            ];

            //die($guzzleCallOptions['body']);

            $promises[] = $client->requestAsync('POST', 'https://ws.isiknowledge.com/cps/xrpc', $guzzleCallOptions);
            $results = Promise\settle($promises)->wait();
            $xmlResponse = '';

            foreach($results as $k => $result) {
                if($result['state'] == 'fulfilled' && isset($result['value'])) {
                    $res = $result['value'];
                    $xmlResponse = (string)$res->getBody();
                    $xml = new \SimpleXMLElement($xmlResponse);

                    foreach($xml->fn->map->map as $k => $v) {
                        
                        $idString = (string)$v['name']; // cite_1234 
                        $id = intval(str_replace('cite_', '', $idString));

                        $dbItem = [
                            'id' => $id,
                            'type' => $items[$id]->type,
                            'wos_id' => null,
                            'wos_citations_count' => null, 
                        ];
                        
                        foreach($v->map->val as $kk => $vv) {

                            if($vv['name'] == 'timesCited') {
                                $dbItem['wos_citations_count'] = intval($vv);
                            }
                            if($vv['name'] == 'ut') {
                                $dbItem['wos_id'] = 'WOS:' . (string)$vv;
                            }
                        }

                        $dbItem['wos_citations_last_updated'] = date('Y-m-d H:i:s');
                        $insertPlaceholders[] = '(?, ?, ?, ?, ?)';
                        $dbValues = array_merge($dbValues, array_values($dbItem));

                        $dbItems[$id] = $dbItem;
                        
                    }
                }
                else {
                    dd($result['reason']->getMessage());
                }
            }
        }

        $data = compact('dbItems', 'insertPlaceholders', 'dbValues');

        return $data;
    }

    public function copyWosCitationsCountToEs($limit = null, $skip = 0, &$bar = null) 
    {
        $results = DB::table('nextico_structure_items')
            ->select('id', 'wos_citations_count')
            ->where('layer_1', 1) 
            ->where('wos_citations_count', '>', 0)
            //->limit(500)
            ->get();

        $esItemsBulkIndex = Config::get('nextico.structure::current_items_bulk_index_name');
        $esItemsBulkType = Config::get('nextico.structure::current_items_type_name');

        $esItems = EsItems::instance($esItemsBulkIndex, $esItemsBulkType);

        for($i = 0; $i < count($results); $i++) {

            $params["body"][]= [
                    "update" => [
                        "_index" => $esItemsBulkIndex,
                        "_type" => $esItemsBulkType,
                        "_id" => $results[$i]->id,
                    ]
                ];
        
            $params["body"][]= [
                    "doc" => [
                        "wos_citations_count" => $results[$i]->wos_citations_count,
                    ]
                ];
        
            // Every 1000 documents stop and send the bulk request
            if ($i % 1000 == 0) {
                $responses = $esItems->esClient->bulk($params);
        
                // erase the old bulk request
                $params = ['body' => []];
        
                // unset the bulk response when you are done to save memory
                unset($responses);
            } 
        }
        
        // Send the last batch if it exists
        if (!empty($params['body'])) {
            $responses = $esItems->esClient->bulk($params);
        }
    }

}