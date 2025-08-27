<?php namespace Nextico\Translate;

use App;
use Cms\Classes\Theme;
use Config;
use Nextico\Translate\Components\LanguagePicker;
use Event;
use RainLab\Pages\Classes\Page;
use RainLab\Translate\Classes\Translator;
use System\Classes\PluginBase;

class Plugin extends PluginBase
{
    public function boot()
    {
        // Register middleware
        $this->app['Illuminate\Contracts\Http\Kernel']
            ->pushMiddleware('Nextico\Translate\Middleware\TranslateMiddleware');

        App::before(function () {
            // Share the variables with the CMS template system
            Event::listen('cms.page.beforeDisplay', function ($controller, $url, $page) {
                $controller->vars['currentLanguage'] = Translator::instance()->getLocale();
            });
        });

        Page::extend(function($model)
        {
            // allow in-page localisation of page urls, so we can link to various language versions of items 
            $model->addDynamicMethod('getLocaleUrl', function() use($model)
            {
                return $model->jtahCountries;
            });

        });
    }
    
    public function registerComponents()
    {
        return [
           'Nextico\Translate\Components\LanguagePicker' => 'languagePicker',
        ];
    }

    public function registerSettings()
    {
    }

    public function registerMarkupTags() {
        return [
            'filters' => [
                'localeAsset' => [$this, 'getLocaleAsset'], 
                'localePageUrl' => [$this, 'localePageUrl'], 
            ],
        ];
    }

    public function getLocaleAsset($assetPath, $locale = '') {
        
        $defaultLocale = Translator::instance()->getDefaultLocale();

        $theme = Theme::getActiveTheme();
        $themePath = $theme->getPath();
        $themeDir = $theme->getDirName();

        $_url = Config::get('cms.themesPath', '/themes').'/' . $themeDir;

        $locale = !empty($locale) ? $locale : Translator::instance()->getLocale();
        $locale = !empty($locale) ? $locale : Translator::instance()->getDefaultLocale();

        $ext = pathinfo($assetPath, PATHINFO_EXTENSION);

        if($locale != $defaultLocale) {
            $localeAssetPath = str_replace('.' . $ext, '-' . $locale . '.' . $ext, $assetPath);
            if(file_exists($themePath . '/' . $localeAssetPath)) {
                $assetPath = $localeAssetPath;
            }
        }

        $_url .= '/' . $assetPath;
        $url = url($_url);

        return $url;
    }

    public function localePageUrl($url) 
    {

        $translator = Translator::instance();
        $currentLocale = $translator->getLocale();
        $defaultLocale = $translator->getDefaultLocale();

        $theme = Theme::getEditTheme();
        $pageRecords = Page::listInTheme($theme);

        foreach ($pageRecords as $fileName => $page)
        {
            $defaultUrl = $page->getSettingsUrlAttributeTranslated($defaultLocale);
            if($defaultUrl == $url) {
                $newUrl = $page->getSettingsUrlAttributeTranslated($currentLocale);
                if(empty($newUrl)) {
                    $newUrl = $url;
                }
                return $translator->getPathInLocale($newUrl);
            }
        }
        return $url;
    }


    
}
