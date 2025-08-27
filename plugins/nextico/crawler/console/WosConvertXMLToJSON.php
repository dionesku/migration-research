<?php
namespace Nextico\Crawler\Console;

use Illuminate\Console\Command;
use Symfony\Component\Console\Input\InputOption;
use Nextico\Crawler\Classes\WOSItemParserGeneric;
use Nextico\Crawler\Models\WosItem as WosItemModel;

class WosConvertXMLToJSON extends Command
{

    public $wosItemParser;
    public $wosItemParserXml;


    /**
     * @var string The console command name.
     */
    protected $name = 'wos-convert-xml-to-json';

    /**
     * @var string The console command description.
     */
    protected $description = 'Read old raw_xml data from WosItem and convert it to raw_json; for now we just dump it to console';

    /**
     * Get the console command options.
     * @return array
     */
    protected function getOptions()
    {
        return [
            ['wosId', '-w', InputOption::VALUE_OPTIONAL, 'Optional Wos_id of item to convert'],
            ['limit', '-l', InputOption::VALUE_OPTIONAL, 'Limit the number of import to sync. Default: All'],
        ];
    }

    /**
     * Execute the console command.
     * @return void
     */
    public function handle()
    {
        $wosId = $this->option('wosId');
        $limit = $this->option('limit') || 10;

        $this->wosItemParser = new WOSItemParserGeneric();

        $query = WosItemModel::whereNotNull('raw_xml')
            ->select('id', 'raw_xml', 'wos_id', 'raw_json');

        if ($wosId) {
            $query->where('wos_id', $wosId);
        }
        if($limit) {
            $query->limit($limit);
        }

        $items = $query->get();

        foreach ($items as $item) {
            $wosItemData = $this->wosItemParser->parseItem($item);
            dump($wosItemData); 
        }

        dd('END');
    }

}
