<?php namespace Nextico\Resoma\Controllers;

use Backend\Classes\Controller;
use BackendMenu;

class Publications extends Controller
{
    public $implement = [        'Backend\Behaviors\ListController',        'Backend\Behaviors\FormController',        'Backend\Behaviors\ReorderController'    ];
    
    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';
    public $reorderConfig = 'config_reorder.yaml';

    public $requiredPermissions = [
        'resoma.manage_publications' 
    ];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Nextico.Resoma', 'main-menu-item', 'side-menu-item4');
    }
}
