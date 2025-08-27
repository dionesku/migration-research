<?php namespace Nextico\Structure\Controllers;

use Backend\Classes\Controller;
use BackendMenu;
use Nextico\Structure\Controllers\ItemsBase;

class DoctoralDissertations extends ItemsBase
{

    public $requiredPermissions = [
        'manage_items' 
    ];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Nextico.Structure', 'main-menu-item2', 'side-menu-item12');
    }
}
