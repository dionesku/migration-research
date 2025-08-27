<?php namespace Nextico\Crawler\Controllers;

use Backend\Classes\Controller;
use BackendMenu;

class DoiFiles extends Controller
{
    public $implement = [        'Backend\Behaviors\ListController',        'Backend\Behaviors\FormController'    ];
    
    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';

    public $requiredPermissions = [
        'manage_importers' 
    ];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Nextico.Crawler', 'main-menu-item', 'side-menu-item5');
    }
}
