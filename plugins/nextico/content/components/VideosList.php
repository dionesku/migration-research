<?php namespace Nextico\Content\Components;

use Cms\Classes\ComponentBase;
use Nextico\Content\Models\Video as VideoModel;

class VideosList extends ComponentBase
{

    public $items;

    public function componentDetails()
    {
        return [
          'name' => 'List of Videos',
          'description' => 'Display a list of Video items'
        ];
    }
        
    public function onRun() 
    {
        parent::onRun(); 

        $this->page['pageCssAssets'] = [
            '~/plugins/nextico/content/assets/scss/videos.scss',
        ];

        $this->items = VideoModel::orderBy('sort_order', 'asc')->get();

    }

}
