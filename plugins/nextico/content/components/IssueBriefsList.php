<?php namespace Nextico\Content\Components;

use Cms\Classes\ComponentBase;
use Nextico\Content\Models\Item as ItemModel;

class IssueBriefsList extends ComponentBase
{

    public $items;

    public function componentDetails()
    {
        return [
          'name' => 'Issue Briefs List',
          'description' => 'Display a list of Issue Briefs linked to the attached files'
        ];
    }
    
    public function onRun() 
    {
        parent::onRun(); 

        $this->page['pageCssAssets'] = [
            '~/plugins/nextico/content/assets/scss/issue-briefs.scss',
        ];

        $this->items = ItemModel::orderBy('updated_at', 'desc')->get();

    }

}