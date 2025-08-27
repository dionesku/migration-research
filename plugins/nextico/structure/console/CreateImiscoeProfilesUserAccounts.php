<?php namespace Nextico\Structure\Console;

use Auth;
use DB;
use Illuminate\Console\Command;
use Symfony\Component\Console\Input\InputOption;
use Rainlab\User\Models\User as UserModel;
use Nextico\Structure\Models\Expert as ExpertModel;

class CreateImiscoeProfilesUserAccounts extends Command
{
    
    /**
     * Find the expert profiles that have an imiscoe_id but don't have a user_id and create user accounts for them  
     * 
     * @var string The console command name.
     */
    protected $name = 'create-imiscoe-profiles-user-accounts';

    /**
     * @var string The console command description.
     */
    protected $description = 'Find the expert profiles that have an imiscoe_id but don\'t have a user_id and create user accounts for them';
    
    /**
     * Get the console command options.
     * @return array
     */
    protected function getOptions()
    {
        return [
            ['simulate', '-s', InputOption::VALUE_OPTIONAL, 'Simulate the command. Useful to get some info about the users needed to be created', false],
            ['imiscoeId', '-i', InputOption::VALUE_OPTIONAL, 'Generate a user only for this imiscoe profile', null],
        ];
    }

    /**
     * Execute the console command.
     * @return void
     */
    public function handle()
    {        
        $simulate = $this->option('simulate') === 'true' || $this->option('simulate') === true || $this->option('simulate') == 1;
        $imiscoeId = $this->option('imiscoeId');

        $this->info(" Started creating missing IMISCOE profiles user accounts "); 

        $baseQuery = ExpertModel::where('user_id', 0)
            ->where('imiscoe_id', '>', 0)
            ->whereNotNull('imiscoe_email');

        if($imiscoeId > 0) {
            $baseQuery->where('imiscoe_id', $imiscoeId);
        }

        $orphanImiscoeProfiles = $baseQuery->get();
        
        $total = $orphanImiscoeProfiles->count();

        if($total && !$simulate) {

            $bar = $this->output->createProgressBar();
            $bar->setFormat(" %current%/%max% [%bar%] %percent:3s%%    Time elapsed: %elapsed:6s%\r\n");

            $bar->start($total);

            foreach($orphanImiscoeProfiles as $profile) {

                DB::transaction(function() use($profile, $bar) {
                    $password = substr(md5($profile->imiscoe_email . 'sdfasdfasd'), 0, 12);
                    $userData = [
                        'name' => $profile->first_name . ' ' . $profile->last_name,
                        'email' => $profile->imiscoe_email, 
                        'password' => $password,
                        'password_confirmation' => $password,
                    ];
                    $newUser = Auth::register($userData);
                    $profile->user_id = $newUser->id;
                    $profile->save();

                    // generate a reset password code for this user 
                    $newUser->getResetPasswordCode();

                    $bar->advance();
                });
                
            }

            $bar->finish();
        }
        dump($orphanImiscoeProfiles->slice(0, 5)->toArray());
        dd($simulate, $total); 
        
        return $this->info(" Finished creating missing IMISCOE profiles user accounts");
    }



}
