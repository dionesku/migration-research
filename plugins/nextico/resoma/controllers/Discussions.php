<?php namespace Nextico\Resoma\Controllers;

use Backend\Classes\Controller;
use BackendMenu;

class Discussions extends Controller
{
    public $implement = [        'Backend\Behaviors\ListController',        'Backend\Behaviors\FormController'    ];
    
    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';

    public $requiredPermissions = [
        'resoma.manage_discussions' 
    ];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Nextico.Resoma', 'main-menu-item', 'side-menu-item3');
    }
}
