<?php namespace Crossmigration\Blog;

use System\Classes\PluginBase;

class Plugin extends PluginBase
{
    public function registerComponents()
    {

        return [

            '\Crossmigration\Blog\Components\NewsBlock' => 'newsblock',
            '\Crossmigration\Blog\Components\Post' => 'post',
        ];
    }

    public function registerSettings()
    {
    }
}
