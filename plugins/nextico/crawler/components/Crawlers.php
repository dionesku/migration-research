<?php namespace Nextico\Crawler\Components;

use Cache;
use Config;
use October\Rain\Database\Collection;
use Cms\Classes\ComponentBase;
use DB;
use Nextico\Crawler\Models\Crawler as CrawlerModel;
use Nextico\Crawler\Models\Source as SourceModel;
use Request;


class Crawlers extends ComponentBase
{
    
    public $crawlersList = [];

    public function componentDetails()
    {
        return [
          'name' => 'Crawlers component',
          'description' => 'Display a list of available crawlers'
        ];
    }
        
    public function init() 
    {    
        parent::init();
    }
  
    public function onRun() 
    {
        parent::onRun();

        $apiCrawlers = CrawlerModel::orderBy('id', 'desc')->get()->pluck('title', 'id')->toArray();
        $htmlCrawlers = SourceModel::orderBy('title', 'asc')->get()->pluck('title', 'id')->toArray();

        

        $crawlers = [];

        foreach($htmlCrawlers as $title) {
            $crawlers[] = [
                'title' => $title,
                'type' => 'HTML',
            ];
        }

        foreach($apiCrawlers as $title) {
            $crawlers[] = [
                'title' => $title,
                'type' => 'API',
            ];
        }

        

        //$crawlers = (new Collection($crawlers))->sortBy('title')->toArray();

        $this->crawlersList = $crawlers;


        
    }
        
        
     
}