<?php
namespace Nextico\User\Console;

use Nextico\Structure\Models\Expert;
use October\Rain\Exception\ApplicationException;
use DB;
use Illuminate\Console\Command;
use Symfony\Component\Console\Input\InputOption;
use Nextico\User\Components\OrcidIntegration;



class OrcidBulkImport extends Command
{

    /**
     * Iterate over all experts and import their ORCID data 
     * 
     * @var string The console command name.
     */
    protected $name = 'orcid-bulk-import';

    /**
     * @var string The console command description.
     */
    protected $description = 'Iterate over all experts and import their ORCID data';

    /**
     * Get the console command options.
     * @return array
     */
    protected function getOptions()
    {
        return [
            ['expertUserId', '-e', InputOption::VALUE_OPTIONAL, 'Limit to 1 expert user ID', null],
            ['afterExpertUserId', '-a', InputOption::VALUE_OPTIONAL, 'Start after this expert user ID', null],
            ['limit', '-l', InputOption::VALUE_OPTIONAL, 'Limit to this number of expert user IDs', null],
        ];
    }

    /**
     * Execute the console command.
     * @return void
     */
    public function handle()
    {
        $expertUserId = $this->option('expertUserId');
        $afterExpertUserId = $this->option('afterExpertUserId');
        $limit = $this->option('limit');

        if ($expertUserId) {
            $orcidExpertUserIds = [$expertUserId];
        } else {
            // find all experts->user_ids that have ORCID either as ID or as URL 
            $query = Expert::where(function ($query) {
                $query->where('meta_data', 'like', '%"orcid":"0%')
                    ->orWhere('meta_data', 'like', '%"orcid":"h%');
            })
                ->orderBy('user_id', 'asc');

            if ($afterExpertUserId) {
                $query = $query->where('user_id', '>', $afterExpertUserId);
            }

            if ($limit) {
                $query = $query->limit($limit);
            }
            $orcidExpertUserIds = $query->get()->pluck('user_id');
        }

        if (count($orcidExpertUserIds) == 0) {
            throw new ApplicationException('No experts found with ORCID data');
        }

        $o = new OrcidIntegration();
        $o->init(true);

        foreach ($orcidExpertUserIds as $expertUserId) {

            $this->info("Importing ORCID data for expert user ID: $expertUserId \n");
            $o->onImportOrcidRecord($expertUserId);
            $this->info("Finished importing ORCID data for expert user ID: $expertUserId \n");

            // sleep for 2 seconds to avoid rate limiting by ORCID
            // sleep(2);
        }

        $this->info("Finished importing ORCID data for experts \n");

        $this->info("Started syncing user-item relations for items imported from ORCID \n");
        $this->updateExpertUserItemLinks();
        $this->info("Finished syncing user-item relations for items imported from ORCID \n");

        // $this->call('sync-items-from-db', ['--fromUpdatedAt' => date('Y-m-d 00:00:00')]);
        // $this->call('update-items-taxonomies', ['--fromUpdatedAt' => date('Y-m-d 00:00:00')]);

    }

    function updateExpertUserItemLinks()
    {
        $this->info("Updating expert user item relations for items imported from ORCID\n\n \n");

        $baseQuery = DB::table('nextico_structure_items_import_log as a')
            ->join('nextico_structure_items as b', 'a.doi', '=', 'b.doi')
            ->select('a.doi', DB::raw('replace(source, "orcid_", "") orcid_id'), 'b.id as item_id')
            ->where('source', 'like', 'orcid_%')
            ->where('a.created_at', '>', date('Y-m-d 00:00:00'))
            ->orderBy('a.created_at', 'asc');

        $total = $baseQuery->count();

        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");
        $bar->start($total);

        $baseQuery->chunk(100, function ($items) use (&$bar) {

            foreach ($items as $item) {
                $expertUserIds = DB::table('nextico_structure_experts')
                    ->where('meta_data', 'like', '%"orcid":"' . $item->orcid_id . '"%')
                    ->pluck('user_id');

                $insertStringArray = [];
                $values = [];

                foreach ($expertUserIds as $expertUserId) {
                    $insertStringArray[] = "(?, ?, ?, ?)";
                    $values[] = $expertUserId;
                    $values[] = $item->item_id;
                    $values[] = date('Y-m-d H:i:s');
                    $values[] = date('Y-m-d H:i:s');
                }

                if (count($insertStringArray) > 0) {
                    $insertString = implode(', ', $insertStringArray);
                    $query = "INSERT INTO nextico_structure_item_user (user_id, item_id, created_at, updated_at) VALUES $insertString ON DUPLICATE KEY UPDATE updated_at = VALUES(updated_at)";

                    DB::insert($query, $values);
                }

                $bar->advance();
            }
        });

        $bar->finish();

        $this->info("Finished updating expert user item relations \n");
    }

}
