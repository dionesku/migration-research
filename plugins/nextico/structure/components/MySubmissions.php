<?php namespace Nextico\Structure\Components;

use Nextico\Structure\Classes\ItemsComponentBase;
use System\Classes\CombineAssets;

class MySubmissions extends ItemsComponentBase
{

    public $esClient;
    
    public function componentDetails()
    {
        return [
          'name' => 'My Submissions component',
          'description' => 'Allow users view their own item submitted from front'
        ];
    }
            
    public function onRun() 
    {
        parent::onRun();
        
        if(!$this->page['user']) {
            return $this->notAuthorized();
        }

        $jsAssets = [
            "~/plugins/nextico/structure/assets/js/items-processing.js",
        ];
        $this->addJs(CombineAssets::combine($jsAssets, base_path()));

        $user = $this->page['user'];

        $this->page['userCanClaimItems'] = true;
        $this->page['userCanEditItems'] = true;
        $this->page['userCanDeleteItems'] = true;

        $page = $this->getCurrentPage(); 
        $size = 100;
        $sortingType = 'id';
        $sortingDirection = 'desc';

        return $this->getUserSubmittedItems($user->id, $page, $size, $sortingType, $sortingDirection); 

        
    }

    public function getCurrentPage() {
        return intval(input('page', 1));
    }
               
}
