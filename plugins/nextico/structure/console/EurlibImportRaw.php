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




class EurlibImportRaw extends Command
{
    
    /**
     * Import EUR Library export data from XML files 
     * run it like this: php artisan eurlib-import-raw -s "/absolute-path-to-xml-file"
     * imported data is stored in nextico_structure_eurlib_items 
     * 
     * @var string The console command name.
     */
    protected $name = 'eurlib-import-raw';

    /**
     * @var string The console command description.
     */
    protected $description = 'Import EUR Lib items from XML files';
    
    /**
     * Get the console command options.
     * @return array
     */
    protected function getOptions()
    {
        return [
            ['sourcePath', '-s', InputOption::VALUE_REQUIRED, 'The path to the XML file to import, without the extension'],
            ['limit', '-l', InputOption::VALUE_OPTIONAL, 'Limit the number of import to sync. Default: All', null],
        ];
    }

    /**
     * Execute the console command.
     * @return void
     */
    public function handle()
    {        
        $sourcePath = $this->option('sourcePath');
        $limit = $this->option('limit', null);

        if(empty($sourcePath) || !file_exists($sourcePath)) {
            throw new ApplicationException('You need to specify a valid source path!');
        }
        
        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");

        $this->info(" Started importing XML from " . $sourcePath);

        // add the number of files directly in root folder + all files inside subfolders 
        $filecount = count(glob($sourcePath . "/*.*")) + count(glob($sourcePath . "/**/*.*"));

        $abstracts = 0;
        $total = 0;

        $bar->start($filecount);

        $instance = self::recursiveDirectoryIterator($sourcePath);

        foreach($instance as $value) {

            self::checkFileContent($value, $total, $abstracts);

            if($total %200 == 0) {
                echo "Found $abstracts in $total files\r\n";
            }
            $bar->advance();

        }

        $bar->finish();

        return $this->info(" Finished importing XML files");

        return false;
    }

    public static function recursiveDirectoryIterator($path) 
    {
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path)) as $file) {
            if (!$file->isDir()) {
                yield $file->getPath() . '/' . $file->getFilename();
            }
        }
    }

    public static function checkFileContent($filePath, &$total, &$abstracts) 
    {
        $total++;

        $content = file_get_contents($filePath);
        $xmlString = simplexml_load_string($content);
        $json = json_encode($xmlString);


        $xml = new \SimpleXMLElement($content);

        $wosId = (string)$xml->UID;

        $abstract = [];
        $hasAbstract = (string)$xml->static_data->summary->pub_info['has_abstract'];

        if($hasAbstract == 'Y') {
            foreach($xml->static_data->fullrecord_metadata->abstracts->abstract->abstract_text->children() as $child) {
                $abstract[] = strip_tags($child->asXML());
            }
        }
        $abstract = implode("\r\n", $abstract);

        $doi = '';
        $identifiers = (array)$xml->dynamic_data->cluster_related->identifiers->children();

        foreach($identifiers['identifier'] as $identifier) {
            if(strpos($identifier['type'], 'doi') !== false) {
                $doi = (string)$identifier['value'];
            }
        }
        
        $citationsCount = intval($xml->dynamic_data->citation_related->tc_list->silo_tc['local_count']);

        $itemData = [
            'wos_id' => $wosId,
            'doi' => $doi, 
            'abstract' => $abstract, 
            'meta_data' => NULL, 
            'citations_count' => $citationsCount,
            'raw_xml' => $content, 
            'raw_json' => $json,
        ];

        // EurlibItemModel::create($itemData);
        EurlibItemModel::updateOrCreate(['wos_id' => $itemData['wos_id']], $itemData);

        if(!empty($abstract)) {
            $abstracts++;
        }

    }


}
