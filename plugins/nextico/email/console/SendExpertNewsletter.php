<?php namespace Nextico\Email\Console;

use Illuminate\Console\Command;
use Nextico\Email\Classes\MailgunApi;
use Symfony\Component\Console\Input\InputOption;
use Nextico\Email\Classes\ExpertsNewsletter;

class SendExpertNewsletter extends Command
{

    /**
     * @var string The console command name.
     */
    protected $name = 'send-expert-newsletter';

    /**
     * @var string The console command description.
     */
    protected $description = 'Build and send personalzed content newsletters to all experts';

    /**
     * Execute the console command.
     * @return void
     */
    public function handle()
    {
        
        $this->info("Started sending expert newsletters");

        $expertsNewsletter = new ExpertsNewsletter();

        try {
            $expertsNewsletter->sendExpertsEmail();
        } catch (\Throwable $th) {
            dd($th);
        }
        
        

        $this->info("Expert newsletters sent successfully.");
        
        
    }


}