<?php

return [
    
    /**
     * Override the config value set in Rainlab.Translate plugin 
     * to prevent using the locale from session and only use the locale from the url 
     * so 
     * cukibo.com/ro would be the Romanian homepage 
     * cukibo.com would be the English homepage (not cukibo.com/en)
     */
    'prefixDefaultLocale' => false,

    /*
    |--------------------------------------------------------------------------
    | Cache timeout in minutes
    |--------------------------------------------------------------------------
    |
    | By default all translations are cached for 24 hours (1440 min).
    | This setting allows to change that period with given amount of minutes.
    |
    | ( For example 43200 for 30 days or 525600 for one year )
    |
    */
    'cacheTimeout'        => 43200,

];