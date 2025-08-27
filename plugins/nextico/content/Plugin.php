<?php namespace Nextico\Content;

use System\Classes\PluginBase;

class Plugin extends PluginBase
{
    /**
     * Registers any front-end components implemented in this plugin.
     *
     * @return array
     */
    public function registerComponents()
    {
        return [
            'Nextico\Content\Components\ContentItemsList' => 'ContentItemsList',
            'Nextico\Content\Components\VideosList' => 'videosList',
        ];
    }

    /**
     * Registers the snippets in order to expose the component as snippet for the static pages
     *
     * @return array Return an array of classes for each exposed component, similar to registerComponents()
     */
    public function registerPageSnippets()
    {
        return [
            'Nextico\Content\Components\ContentItemsList' => 'ContentItemsList',
            'Nextico\Content\Components\VideosList' => 'videosList',
        ];
    }

    public function registerSettings()
    {
    }
}
