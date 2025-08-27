<?php namespace Nextico\Email;

use System\Classes\PluginBase;

class Plugin extends PluginBase
{

    /**
     * Register commands and other things
     *
     * @return void
     */
    public function register()
    {
        // Register console command to clear custom cache
        $this->registerConsoleCommand('send-expert-newsletter', 'Nextico\Email\Console\SendExpertNewsletter');
    }
}
