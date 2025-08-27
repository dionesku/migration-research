<?php namespace Nextico\Content\Components;

use Cms\Classes\ComponentBase;
use Nextico\Content\Models\Item as ItemModel;
use Nextico\Content\Models\IssueBrief;
use Nextico\Content\Models\ResearchAgenda;
use Nextico\Content\Models\Publication;

class ContentItemsList extends ComponentBase
{

    public $items;

    public function componentDetails()
    {
        return [
          'name' => 'Content Items List',
          'description' => 'Display a list of Content Items linked to the attached files'
        ];
    }

    /**
     * Component core function to define components properties available for admins to set
     * @return array
     */
    public function defineProperties()
    {
        return [
            'type' => [
                'title'             => 'Content Type',
                'description'       => 'Select the type of content to show items for',
                'type'              => 'dropdown',
                'options'           => [
                    1   => 'Issue Briefs',
                    2   => 'Publications', 
                    3   => 'Research Agendas', 
                ],
                'required'          => true,
                'default'           => 1,
            ],
        ];
    }
    
    public function onRun() 
    {
        parent::onRun(); 

        $this->page['pageCssAssets'] = [
            '~/plugins/nextico/content/assets/scss/issue-briefs.scss',
        ];

        switch($this->property('type')) {

            case 2: 
                $itemModel = Publication::class;
                break;

            case 3: 
                $itemModel = ResearchAgenda::class;
                break;

            default: 
                $itemModel = IssueBrief::class;
        }

        $this->items = $itemModel::orderBy('updated_at', 'desc')->with('attachment')->get();
    }

}