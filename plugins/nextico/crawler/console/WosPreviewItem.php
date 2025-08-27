<?php namespace Nextico\Crawler\Console;

use Illuminate\Console\Command;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Input\InputArgument;
use Cache;
use Config;
use Nextico\Crawler\Classes\WOSItemParser;
use Nextico\Crawler\Models\WosItem as WosItemModel;

class WosPreviewItem extends Command
{
    /**
     * @var string The console command name.
     */
    protected $name = 'wos-preview-item';

    /**
     * @var string The console command description.
     */
    protected $description = 'Given the WoS ID, reads and parse the raw_json info from the db and returns the data';


    /**
     * Get the console command arguments.
     * @return array
     */
    protected function getArguments()
    {
      return [
        ['wosId', InputArgument::REQUIRED, 'The WoS ID'],
      ];
    }

    /**
     * Execute the console command.
     * @return void
     */
    public function handle()
    {
        $wosId = $this->argument('wosId', null);

        $wosItemParser = new WOSItemParser();

        $item = WosItemModel::where('wos_id', $wosId)->firstOrFail();
        $wosItemData = $wosItemParser->parseItemData(json_decode($item->raw_json, true));
       

        dd($wosItemData); 
    }


}
