<?php namespace Nextico\Structure\Console;

use DB;
use ApplicationException;
use Box\Spout\Reader\ReaderFactory;
use Box\Spout\Common\Type;
use Config;
use Illuminate\Console\Command;
use Nextico\Structure\Models\ItemBase as ItemBaseModel;
use Nextico\Structure\Models\EurlibItem as EurlibItemModel;
use October\Rain\Database\Collection;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;




class EurlibImportItems extends Command
{
    
    /**
     * Parse EUR Library data and update the doctypes  
     * run it like this: php artisan eurlib-import-items
     * or: php artisan eurlib-import-items -l 500 to limit the process to 500 items 
     * data is updated in nextico_structure_eurlib_items 
     * 
     * @var string The console command name.
     */
    protected $name = 'eurlib-import-items';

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
        $chunkSize = 50;

        $this->info(" Started importing EURLIB doctypes ");

        $baseQuery = DB::table('nextico_structure_eurlib_items AS nsei')
                ->select('nsei.wos_id', 'nsei.raw_json', 'nsei.raw_xml', 'nsei.cm_doctype')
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

        $languages = array_flip(Config::get('nextico.structure::language_codes'));

        $baseQuery->chunk($chunkSize, function($items) use(&$count, &$bar, $total, $limit, $languages) {

            $insertString = '';
            $values = [];

            foreach ($items as $item) {

                // skip items that ar not of these types; 
                // it's faster to select them and then skip, than to filter them from the mysql select 
                if(!in_array($item->cm_doctype, [2, 3, 4])) {
                    continue;
                }

                $rawData = json_decode($item->raw_json, true);
                $xml = new \SimpleXMLElement($item->raw_xml);


                // array of corresponding item data to match the placeholders  
                $itemData = [];

                $itemData['wos_id'] = (string)$xml->UID;
                $itemData['type'] = $item->cm_doctype;

                // get the item title and parent title if available 
                $titles = $xml->static_data->summary->titles->title;
                foreach($titles as $title) {
                    $titleType = (string)$title['type'];
                    if($titleType == 'source') {
                        $itemData['parent_data_title'] = (string)$title;
                    }
                    elseif($titleType == 'item') {
                        $itemData['title'] = (string)$title;
                    }
                }
                

                // get DOI, ISSN, EISSN etc. 
                foreach($rawData['dynamic_data']['cluster_related']['identifiers']['identifier'] as $d) {
                    $itemData[$d['@attributes']['type']] = $d['@attributes']['value'];
                }

                // get the pub info 
                $pubinfo = ((array)$xml->static_data->summary->pub_info->attributes())['@attributes'];
                $itemData['year'] = array_get($pubinfo, 'pubyear');
                $itemData['issue'] = array_get($pubinfo, 'issue');
                $itemData['volume'] = array_get($pubinfo, 'vol');
                $itemData['online_publication_date'] = array_get($pubinfo, 'sortdate') ? date('d.m.Y', strtotime(array_get($pubinfo, 'sortdate'))) : null;

                // get the start and end pages 
                $startPage = (string)$xml->static_data->summary->pub_info->page['begin'];
                $endPage = (string)$xml->static_data->summary->pub_info->page['end'];
                if($startPage && $endPage) {
                    $itemData['page_numbers'] = $startPage . '-' . $endPage;
                }

                // get the language info 
                foreach($xml->static_data->fullrecord_metadata->languages->language as $language) {
                    if((string)$language['type'] == 'primary') {
                        $itemData['language'] = array_get($languages, (string)$language);
                    }
                }

                // get the publisher info 
                $itemData['publisher_name'] = (string)$xml->static_data->summary->publishers->publisher->names->name->display_name;
                $fullAddress = (string)$xml->static_data->summary->publishers->publisher->address_spec->full_address;
                $fullAddressArray = explode(',', $fullAddress);
                $publisherCountry = trim(array_pop($fullAddressArray));
                $itemData['publisher_country'] = $publisherCountry;
                $itemData['publisher_city'] = (string)$xml->static_data->summary->publishers->publisher->address_spec->city;

                // get the authors info 
                $itemData['authors'] = [];
                foreach($xml->static_data->summary->names->name as $authorData) {
                    $itemData['authors'][] = [
                        'first_name' => (string)$authorData->first_name,
                        'last_name' => (string)$authorData->last_name,
                        'entity_role' => intval($authorData['seq_no']) == 1 ? 1 : 2,
                    ];
                }

                // get the abstract
                $abstract = [];
                if((string)$xml->static_data->summary->pub_info['has_abstract'] == 'Y') {
                    foreach($xml->static_data->fullrecord_metadata->abstracts->abstract->abstract_text->children() as $child) {
                        $abstract[] = strip_tags($child->asXML());
                    }
                }
                $abstract = implode("\r\n", $abstract);
                $itemData['abstract'] = $abstract;

                // get the keywords 
                $keywords = [];
                foreach($xml->static_data->fullrecord_metadata->keywords->children() as $keyword) {
                    $keywords[] = mb_strtolower((string)$keyword);
                }
                $itemData['keywords'] = implode(',', $keywords);

                // get the citations count 
                $itemData['citations_count'] = intval($xml->dynamic_data->citation_related->tc_list->silo_tc['local_count']);

                //dd($itemData); 

                // insert the new item 
                ItemBaseModel::createItem($itemData, 'import');

                $bar->advance();
                $count++;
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

}
