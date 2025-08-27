<?php namespace Nextico\Structure\Console;

use DB;
use Illuminate\Console\Command;
use Symfony\Component\Console\Input\InputOption;
use Rainlab\User\Models\User as UserModel;
use Nextico\Structure\Models\Expert as ExpertModel;

class SyncImiscoeExpertProfiles extends Command
{
    
    /**
     * Sync the expert profiles from the IMISCOE CIVI CRM database to our expert database, creating expert profiles and user accounts where necessary 
     * We expose the CSV data that DESIGN SERVER exported as a shared Google Sheet as JSON 
     * then crawl and sync that data to our experts database   
     * 
     * @var string The console command name.
     */
    protected $name = 'sync-imiscoe-expert-profiles';

    /**
     * @var string The console command description.
     */
    protected $description = 'Sync the expert profiles from the IMISCOE CIVI CRM database to our expert database, creating expert profiles and user accounts where necessary';
    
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
        $googleJsonUrl = $this->option('googleJsonUrl');
        
        $this->info(" Started syncing the IMISCOE Experts list "); 

        $data = file_get_contents($googleJsonUrl);

        $mappings = [
            'gsx$contactid' => 'imiscoe_id', 
            'gsx$email' => 'imiscoe_email', 
            'gsx$city' => 'city', 
            'gsx$function' => 'function', 
            'gsx$discipline' => 'discipline', 
            'gsx$biography' => 'biography', 
            'gsx$projects' => 'projects', 
            'gsx$country' => 'country', 
            'gsx$firstname' => 'first_name', 
            'gsx$middlename' => 'middle_name', 
            'gsx$lastname' => 'last_name', 
            'gsx$currentemployer' => 'current_employer',  
        ];

        if(!empty($data)) {
            $data = json_decode($data, true);
            $rows = $data['feed']['entry'];

            foreach($rows as $k => $row) {
                $rows[$k] = collect($row)->filter(function($item, $key) {
                    if(strpos($key, 'gsx$') !== false) {
                        return true;
                    }
                });                
            }
            $imiscoeProfilesData = collect($rows)->map(function($item) use($mappings) {
                $item = $item->toArray();
                $itemData = [];
                foreach($item as $k => $v) {
                    if(isset($mappings[$k])) {
                        $itemData[$mappings[$k]] = $item[$k]['$t'];
                    }
                }
                return $itemData;
            });

            $existingProfiles = $this->processProfilesData($imiscoeProfilesData);
            dd($existingProfiles); 

        }
        else {
            $this->error('Google Sheet returned no data!');
        }

        $bar = $this->output->createProgressBar();
        $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");


        return $this->info(" Finished syncing the IMISCOE Experts list");
    }

    protected function processProfilesData($imiscoeProfilesData = []) 
    {
        $newImiscoeProfiles = $this->getNewImiscoeProfiles($imiscoeProfilesData);
    
        // try to find from the new profiles if any of them matches by first_name last_name with some existing profile 
        $existingProfilesByName = [];
        foreach($newImiscoeProfiles as $newProfile) {
            $expertProfile = ExpertModel::where('first_name', $newProfile['first_name'])
                ->whereNull('imiscoe_id')
                ->where('last_name', $newProfile['last_name'])
                ->with('user')
                ->first();

            if(!empty($expertProfile)) {
                $expertProfile->imiscoe_id = $newProfile['imiscoe_id'];
                $expertProfile->imiscoe_email = $newProfile['imiscoe_email'];

                $expertProfile->save();

                $existingProfilesByName[$newProfile['imiscoe_id']] = $expertProfile->toArray();
            }
        }

        // try to find users that have a profile but no imiscoe_id and associate the imiscoe_id to their profile 
        $imiscoeEmails = $imiscoeProfilesData->pluck('imiscoe_id', 'imiscoe_email'); 
        
        $usersWithImiscoeEmails = UserModel::whereIn('email', $imiscoeEmails->keys())
            ->with('expertProfile')
            ->get();

        foreach($usersWithImiscoeEmails as $user) {
            // we have a profile for this user, but is not associated to the correct imiscoe_id and imiscoe_email 
            if(!empty($user->expertProfile) && empty($user->expertProfile->imiscoe_id)) {

                $userEmail = strtolower($user->email);
                $imiscoeId = $imiscoeEmails[$userEmail];
                $user->expertProfile->imiscoe_id = $imiscoeId;
                $user->expertProfile->imiscoe_email = $userEmail;
                $user->expertProfile->save();
            }
        }

        // at this point, we matched and updated all the imiscoe_ids that we could 
        // any new imiscoe profile that doesn't have an imiscoe_id in the db needs to be inserted as a new profile 
        $newImiscoeProfiles = $this->getNewImiscoeProfiles($imiscoeProfilesData);

        foreach($newImiscoeProfiles as $newProfile) {
            $newExpertProfile = ExpertModel::firstOrCreate(['imiscoe_id' => $newProfile['imiscoe_id']], $newProfile);
        }

        // update all the imiscoe_emails to the profiles that have an imiscoe_id 
        foreach($imiscoeProfilesData as $row) {
            ExpertModel::where('imiscoe_id', $row['imiscoe_id'])->update(['imiscoe_email' => $row['imiscoe_email']]);
        }

        // update the user_id of all profiles that have a user account matching by email 
        $users = UserModel::all();
        $cnt = 0;
        foreach($users as $user) {
            $cnt += ExpertModel::where('imiscoe_email', $user->email)
                ->where('user_id', 0)
                ->update(['user_id' => $user->id]);
        }

        

        // merge duplicate Expert profiles by imiscoe_id and remove duplicates 
        $duplicateImiscoeIds = DB::table('nextico_structure_experts')
            ->select(DB::raw('count(*) as cnt, imiscoe_id'))
            ->groupBy('imiscoe_id')
            ->having('cnt', 2) 
            ->get()
            ->pluck('imiscoe_id')
            ->toArray(); 

        $duplicateProfiles = ExpertModel::whereIn('imiscoe_id', $duplicateImiscoeIds)
            ->orderBy('id', 'desc')
            ->get();

        $duplicateProfilesToUpdate = [];
        $duplicateProfilesToRemove = [];
        $duplicateProfilesToKeep = [];
        

        foreach($duplicateProfiles as $profile) {
            $imiscoeId = $profile->imiscoe_id;
            if(!isset($duplicateProfilesToUpdate[$imiscoeId])) {
                $duplicateProfilesToUpdate[$imiscoeId] = $profile;
                $duplicateProfilesToKeep[] = $profile->id;
            }
            else {
                foreach($profile->toArray() as $k => $v) {
                    if(empty($duplicateProfilesToUpdate[$imiscoeId]->{$k}) && !empty($v)) {
                        $duplicateProfilesToUpdate[$imiscoeId]->{$k} = $v;
                    }
                }
                $duplicateProfilesToRemove[] = $profile->id;
            }
        }
        // save merged profiles 
        foreach($duplicateProfilesToUpdate as $profile) {
            $profile->save();
        }
        // delete the duplicates 
        $removedCnt = ExpertModel::whereIn('id', $duplicateProfilesToRemove)->delete();

        // dd($duplicateProfilesToKeep, $duplicateProfilesToRemove, $removedCnt); 

        // change all profiles that have an existing user_id associated to public
        ExpertModel::where('user_id', '>', 0)->update([
            'public' => 1
        ]);


        if($this->option('createMissingUserAccounts') === 'true' || $this->option('createMissingUserAccounts') === true || $this->option('createMissingUserAccounts') == 1) {
            $this->call('create-imiscoe-profiles-user-accounts', ['--simulate' => false]);
        }
    
        dd('END');
    }

    /**
     * Find all the new profiles that don't have a corresponding imiscoe_id profile in the experts table 
     */
    protected function getNewImiscoeProfiles($imiscoeProfilesData = []) 
    {
        $newImiscoeProfiles = [];

        $imiscoeDataByIds = $imiscoeProfilesData->keyBy('imiscoe_id');
        $imiscoeIds = $imiscoeDataByIds->keys()->toArray();

        // find previously imported expert profiles and update their email 
        $existingImiscoeProfiles = ExpertModel::whereIn('imiscoe_id', $imiscoeIds)->get();

        $existingImiscoeProfilesIds = $existingImiscoeProfiles->pluck('imiscoe_id')->toArray();

        $newImiscoeProfiles = $imiscoeProfilesData->filter(function($item) use($existingImiscoeProfilesIds) {
            if(!in_array($item['imiscoe_id'], $existingImiscoeProfilesIds)) {
                return true;
            }
            else {
                return false;
            }
        });

        return $newImiscoeProfiles;
    }

}
