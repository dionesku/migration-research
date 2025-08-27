<?php namespace Nextico\Crawler\Console;

use Illuminate\Console\Command;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Input\InputArgument;
use Cache;
use Config;

class ApiCache extends Command
{
    /**
     * @var string The console command name.
     */
    protected $name = 'apicache:clear';

    /**
     * @var string The console command description.
     */
    protected $description = 'Clears the cache for the given custom store.';

    /**
     * Execute the console command.
     * @return void
     */
    public function handle()
    {

        $store = $this->argument('store');
        
        if (!is_null(Config::get('cache.stores.' . $store))) {
            
            Cache::store($store)->flush();
            $this->info($store . ' cache cleared successfully.');

        } else {
            $existingStores = implode(", ", array_keys(Config::get('cache.stores')));
            $this->error('"'. $store . '" cache store doesn\'t exist. Available cache stores are: ' . $existingStores);
        }

    }

    /**
     * Get the console command arguments.
     * @return array
     */
    protected function getArguments()
    {
      return [
        ['store', InputArgument::OPTIONAL, 'The cache store (ie "apicache")', 'apicache'],
      ];
    }

}
