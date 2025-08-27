<?php namespace Nextico\Crawler\Controllers;

use Backend\Classes\Controller;
use BackendMenu;

class WosItems extends Controller
{
    public $implement = [        'Backend\Behaviors\ListController',        'Backend\Behaviors\FormController'    ];
    
    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';

    public $requiredPermissions = [
        'manage_wos_items' 
    ];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Nextico.Crawler', 'main-menu-item', 'side-menu-item');
    }
}
