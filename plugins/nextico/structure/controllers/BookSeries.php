<?php namespace Nextico\Structure\Controllers;

use Backend\Classes\Controller;
use BackendMenu;

class BookSeries extends Controller
{
    public $implement = [        'Backend\Behaviors\ListController',        'Backend\Behaviors\FormController'    ];
    
    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';

    public $requiredPermissions = [
        'manage_items' 
    ];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Nextico.Structure', 'main-menu-item2', 'side-menu-item11');
    }
}
