<?php namespace Nextico\Content\Controllers;

use Backend\Classes\Controller;
use BackendMenu;

class ResearchAgendas extends Controller
{
    public $implement = [        'Backend\Behaviors\ListController',        'Backend\Behaviors\FormController'    ];
    
    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';

    public $requiredPermissions = [
        'content.manage_items' 
    ];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Nextico.Content', 'main-menu-item', 'side-menu-item4');
    }
}
