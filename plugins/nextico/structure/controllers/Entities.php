<?php namespace Nextico\Structure\Controllers;

use Backend\Classes\Controller;
use BackendMenu;
use Nextico\Structure\Models\Taxonomy as TaxonomyModel;

class Entities extends Controller
{
    
    public $implement = [
        'Backend\Behaviors\ListController',
        'Backend\Behaviors\FormController',
        'Nextico\Structure\Behaviors\TaxonomiesController',
    ];
    
    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';

    public $requiredPermissions = [
        'manage_entities' 
    ];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Nextico.Structure', 'main-menu-item', 'side-menu-item');
    }
    
    public function formExtendFields($form) {

        $tabFields = TaxonomyModel::getTaxonomyTabFields();

        $form->addTabFields($tabFields);

    }
}
