<?php namespace Crossmigration\Blog\Components;

use ApplicationException;
use Cms\Classes\ComponentBase;
use Crossmigration\Blog\Models\Post as PostModel;
use Response;
use System\Classes\CombineAssets;


class Post extends ComponentBase
{

    public function componentDetails()
    {
        return [
            'name'        => 'Post Details',
        ];
    }

    function onStart()
    {
        
    }

    public function onRun() 
    {
        $slug = $this->param('slug');

        $post = PostModel::where('slug', $slug)->first();

        // check if we have a post with this slug 
        if(empty($post)) {
            return \Response::make($this->controller->run('404'), 404);
        }

        // all good, assign the post to the page variable 
        $this->page['post'] = $post;

    }
}
