<?php namespace Crossmigration\Blog\Components;

use ApplicationException;
use Cms\Classes\ComponentBase;
use Crossmigration\Blog\Models\Post as PostModel;
use System\Classes\CombineAssets;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Request;

class NewsBlock extends ComponentBase
{

    public function componentDetails()
    {
        return [
            'name'        => 'Post List',
            'description' => 'Implements a simple to-do list.'
        ];
    }

    /**
     * Component core function to define components properties available for admins to set
     * @return array
     */
    public function defineProperties()
    {
        return [
            'number_of_posts' => [
                'title'             => 'Number of Posts',
                'description'       => 'Select the number of posts to display',
                'type'              => 'string',
                'required'          => false,
                'default'           => 4,
            ],
            'show_pagination' => [
                'title'             => 'Show Pagination',
                'type'              => 'checkbox',
                'required'          => false,
                'default'           => false,
            ],
        ];
    }

    public function onRun() 
    {

        //$this->addCss(CombineAssets::combine(['~/plugins/crossmigration/blog/assets/scss/blog.scss'], base_path()));
        $this->addJs(CombineAssets::combine(['~/plugins/crossmigration/blog/assets/js/scripts.js'], base_path()));

        $page = intval(input('page', 1));
        $perPage = $this->property('number_of_posts') > 0 ? $this->property('number_of_posts') : 4;
        
        if($this->property('show_pagination')) {

            $skip = ($page - 1) * $perPage;

            $total = PostModel::count();
            $items = PostModel::with('main_image')->orderBy('created_at', 'desc')->skip($skip)->take($perPage)->get();

            $paginator = new LengthAwarePaginator([], $total, $perPage, $page, []);
            $paginator->setPath($this->page->url);
            $this->page['paginator'] = $paginator;
        }
        else {
            $items = PostModel::with('main_image')->orderBy('created_at', 'desc')->skip(0)->take($perPage)->get();
        }

        

        foreach($items as $k => $item) {
            $items[$k]->body = strip_tags($item->body, '<p><b><i><em><strong><br>');
        }
        $this->page['newsItems'] = $items; 

        if (Request::ajax()) {
            return ['#posts-list-holder' => $this->renderPartial('@partials/_posts-list.htm')];
        }
        
    }
}
