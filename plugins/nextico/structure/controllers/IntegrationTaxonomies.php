<?php namespace Nextico\Structure\Controllers;

use Backend\Classes\Controller;
use BackendMenu;

class IntegrationTaxonomies extends Controller
{
    public $implement = [        'Backend\Behaviors\ListController',        'Backend\Behaviors\FormController',        'Backend\Behaviors\ReorderController'    ];
    
    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';
    public $reorderConfig = 'config_reorder.yaml';

    public $requiredPermissions = [
        'manage_taxonomies' 
    ];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Nextico.Structure', 'main-menu-item4', 'side-menu-item2');
    }
}
