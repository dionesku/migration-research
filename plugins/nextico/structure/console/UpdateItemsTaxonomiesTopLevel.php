<?php namespace Nextico\Structure\Console;

use Illuminate\Console\Command;
use Nextico\Structure\Controllers\ItemsBase as ItemsBaseController;
use Nextico\Structure\Models\Taxonomy as TaxonomyModel;
use Nextico\Structure\Classes\Taxonomies as TaxonomiesClass;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;

class UpdateItemsTaxonomiesTopLevel extends Command
{
    /**
     * Sync items from db in elastic search 
     * @var string The console command name.
     */
    protected $name = 'update-items-taxonomies-top-level';

    /**
     * @var string The console command description.
     */
    protected $description = 'Update items taxonomies array field in ElasticSearch for top level taxonomy groups';

    protected $topLevelTaxonomies = [
        // Migration Processes  
        2, 26, 48, 1, 

        // Migration consequences 
        62, 72, 83, 91, 61, 

        // Migration Governance
        113, 123, 131, 149, 112, 

        // Cross-cutting topics in migration research
        156, 160, 155, 

        // Disciplines 
        163, 181, 162, 

        // Methods 
        195, 200, 206, 214, 222, 194, 

        // Geographies
        230, 239, 433, 229, 

    ];
    
    /**
     * Get the console command options.
     * @return array
     */
    protected function getOptions()
    {
        return [
            ['taxonomyId', '-t', InputOption::VALUE_OPTIONAL, 'The ID of the taxonomy to sync. Default: All', null],
        ];
    }

    /**
     * Execute the console command.
     * @return void
     */
    public function handle()
    {        
        $taxonomyId = $this->option('taxonomyId', null);

        if(!empty($taxonomyId)) {
            if(!in_array($taxonomyId, $this->topLevelTaxonomies)) {
                $this->error('The specified Taxonomy ID is not a top level one. Top level taxonomies are: ' . implode(', ', $this->topLevelTaxonomies));
                exit;
            }
            $taxonomies = [$taxonomyId];
        }
        else {
            $taxonomies = $this->topLevelTaxonomies;
        }

        foreach($taxonomies as $taxonomyId) {

            $this->info('Updating Top Level taxonomy: ' . $taxonomyId);
            $this->call('update-items-taxonomies', ['--taxonomyId' => $taxonomyId]);
        }
        
        $this->info('Top level taxonomies updated'); 
    }


}
