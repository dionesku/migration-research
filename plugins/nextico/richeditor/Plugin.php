<?php namespace Nextico\Richeditor;

use Backend;
use Event;
use System\Classes\PluginBase;
use Backend\FormWidgets\RichEditor;
use Backend\Classes\Controller;
use Nextico\Richeditor\Classes\SnippetParser;
use RainLab\Pages\Controllers\Index as StaticPage;

/**
 * richeditor Plugin Information File
 */
class Plugin extends PluginBase
{
    /**
     * @var array Plugin dependencies
     */
    public $require = ['RainLab.Pages'];

    /**
     * Returns information about this plugin.
     *
     * @return array
     */
    public function pluginDetails()
    {
        return [
            'name'        => 'Richeditor',
            'description' => 'Custom plugin for Froala editor',
            'author'      => 'Dragos Ionescu for NEXTICO (based on Tough Developer original plugin)',
            'icon'        => 'icon-newspaper-o'
        ];
    }

    /**
     * Register method, called when the plugin is first registered.
     *
     * @return void
     */
    public function register()
    {

    }

    /**
     * Boot method, called right before the request route.
     *
     * @return array
     */
    public function boot()
    {
        // Extend controllers to always have Static Page methods
        Controller::extend(function($widget){
            $widget->addDynamicMethod('onGetInspectorConfiguration', function() {
                return (new StaticPage)->onGetInspectorConfiguration();
            });

            $widget->addDynamicMethod('onGetSnippetNames', function() {
                return (new StaticPage)->onGetSnippetNames();
            });

            $widget->addDynamicMethod('onInspectableGetOptions', function() {
                return (new StaticPage)->onInspectableGetOptions();
            });
        });

        RichEditor::extend(function($widget) {
            // Adds default CSS/JS for snippets from Rainlab Pages Plugin
            $widget->addCss('/plugins/rainlab/pages/assets/css/pages.css');
            $widget->addJs('/plugins/rainlab/pages/assets/js/pages-page.js');
            $widget->addJs('/plugins/rainlab/pages/assets/js/pages-snippets.js');

            // Adds custom javascript
            $widget->addJs('/nextico/snippets/list.js');
            $widget->addJs('/plugins/nextico/richeditor/assets/js/nextico.snippets.plugin.js');
        });


    }

    public function registerMarkupTags()
    {
        return [
            'filters' => [
                'parseSnippets' => function($html) {
                    return SnippetParser::parse($html);
                }
            ]
        ];
    }

}
