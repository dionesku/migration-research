<?php

namespace Nextico\Structure;

use Auth;
use Illuminate\Support\Facades\Event;
use Nextico\Structure\Classes\CustomValidator;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\View;
use October\Rain\Support\Facades\Yaml;
use System\Classes\PluginBase;
use Nextico\Structure\Models\Expert as ExpertModel;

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
            'Nextico\Structure\Components\ItemFormFront' => 'itemFormFront',
            'Nextico\Structure\Components\Experts' => 'expertsList',
            'Nextico\Structure\Components\TaxonomiesList' => 'taxonomiesList',
            'Nextico\Structure\Components\TaxonomiesListAdvanced' => 'taxonomiesListAdvanced',
            'Nextico\Structure\Components\TaxonomyConfigsList' => 'taxonomyConfigsList',
            'Nextico\Structure\Components\Search' => 'search',
            'Nextico\Structure\Components\ItemDetail' => 'itemDetail',
            'Nextico\Structure\Components\Chords' => 'chords',
            'Nextico\Structure\Components\MySubmissions' => 'mySubmissions',
            'Nextico\Structure\Components\LayerOneConfig' => 'layerOneConfig',
            'Nextico\Structure\Components\ExpertForm' => 'expertProfileForm',
            'Nextico\Structure\Components\Scenarios' => 'scenarios',
            'Nextico\Structure\Components\ContentStats' => 'contentStats',
        ];
    }

    /**
     * Registers any front-end snippets implemented in this plugin.
     *
     * @return array
     */
    public function registerPageSnippets()
    {
        return [
            'Nextico\Structure\Components\Scenarios' => 'scenarios',
        ];
    }

    public function boot()
    {

        // register our extended validator
        Validator::resolver(function ($translator, $data, $rules, $messages, $customAttributes) {
            return new CustomValidator($translator, $data, $rules, $messages, $customAttributes);
        });

        // register Excel Service Provider 
        // as explained here https://octobercms.com/forum/post/adding-a-service-provider-in-a-plugin#post-1764 
        \App::register('Maatwebsite\Excel\ExcelServiceProvider');

        // allow complex repeater fields in static pages
        // to be used for landing pages sections and other
        Event::listen('backend.form.extendFieldsBefore', function (\Backend\Widgets\Form $form) {

            if (
                !$form->getController() instanceof \Cms\Controllers\Index ||
                !$form->model instanceof \Cms\Classes\Page ||
                $form->isNested
            ) {
                return;
            }

            if ($form->model->layout == 'dark-subheader-about') {
                // $data = post();
                // dd($data);
                // dd('xxxxx'); 

                $fields = Yaml::parseFile(plugins_path('nextico/structure/meta/page-sections-repeaters.yaml'));

                $form->tabs['fields']['viewBag[faq_sections]'] = [
                    'tab'      => 'Sections',
                    'type'     => 'repeater',
                    'prompt' => 'Add new section',
                    'form'     => ['fields' => $fields],
                    'cssClass' => 'secondary-tab',
                ];
                $data = post();
                //dd($data);
                //dd($form);

            }
        });

        // Extend all backend form usage
        // Event::listen('backend.form.extendFields', function ($widget) {

        //     // Only for the CMS Index controller
        //     if (!$widget->getController() instanceof \Cms\Controllers\Index) {
        //         return;
        //     }

        //     // Only for the Page model
        //     if ($widget->model instanceof \Cms\Classes\Page) {
        //         // Add custom fields...
        //         $tabFields = $widget->tabFields;
        //         dd($tabFields);
        //         $widget->tabFields['fields']['viewBag[faq_sections]'] = [
        //             'tab' => 'FAQ',
        //             'type' => 'repeater',
        //             'span' => 'full',
        //             'form' => [
        //                 'fields' => [
        //                     'faq_section_title' => [
        //                         'type' => 'text',
        //                         'span' => 'full',
        //                         'label' => 'Section Title',
        //                     ],
        //                     'faq_section_description' => [
        //                         'type' => 'richeditor',
        //                         'span' => 'full',
        //                         'size' => 'large',
        //                         'label' => 'Section Title',
        //                     ],
        //                     'faq_section_entries' => [
        //                         'type' => 'repeater',
        //                         'span' => 'full',
        //                         'form' => [
        //                             'fields' => [
        //                                 'faq_question' => [
        //                                     'type' => 'text',
        //                                     'span' => 'full',
        //                                     'label' => 'Question',
        //                                 ],
        //                                 'faq_answer' => [
        //                                     'type' => 'richeditor',
        //                                     'span' => 'full',
        //                                     'size' => 'large',
        //                                     'label' => 'Answer',
        //                                 ],
        //                             ],
        //                         ],
        //                     ],
        //                 ],
        //             ],
        //         ];
        //     }
        // });

        parent::boot();
    }

    /**
     * Register commands and other things
     *
     * @return void
     */
    public function register()
    {
        // Register console command to clear custom cache
        $this->registerConsoleCommand('sync-items-from-db', 'Nextico\Structure\Console\SyncItemsFromDb');
        $this->registerConsoleCommand('update-items-taxonomies', 'Nextico\Structure\Console\UpdateItemsTaxonomies');
        $this->registerConsoleCommand('update-items-taxonomies-top-level', 'Nextico\Structure\Console\UpdateItemsTaxonomiesTopLevel');
        $this->registerConsoleCommand('import-cordis', 'Nextico\Structure\Console\ImportCordis');
        $this->registerConsoleCommand('update-items-layer-one', 'Nextico\Structure\Console\UpdateItemsLayerOne');
        $this->registerConsoleCommand('update-items-layer-one-to-db', 'Nextico\Structure\Console\UpdateItemsLayerOneToDb');
        $this->registerConsoleCommand('update-current-index-alias', 'Nextico\Structure\Console\UpdateCurentIndexAlias');
        $this->registerConsoleCommand('eurlib-import-raw', 'Nextico\Structure\Console\EurlibImportRaw');
        $this->registerConsoleCommand('eurlib-sync-items-to-db', 'Nextico\Structure\Console\EurlibSyncItemsToDb');
        $this->registerConsoleCommand('eurlib-import-raw-doctype', 'Nextico\Structure\Console\EurlibImportRawDoctype');
        $this->registerConsoleCommand('eurlib-import-items', 'Nextico\Structure\Console\EurlibImportItems');
        $this->registerConsoleCommand('eurlib-import-items-bulk', 'Nextico\Structure\Console\EurlibImportItemsBulk');
        $this->registerConsoleCommand('wos-import-items-bulk', 'Nextico\Structure\Console\WosImportItemsBulk');
        $this->registerConsoleCommand('cleanup-duplicates', 'Nextico\Structure\Console\CleanupDuplicates');
        $this->registerConsoleCommand('import-giacomo-data-sets', 'Nextico\Structure\Console\ImportGiacomoDataSets');
        $this->registerConsoleCommand('wos-update-citations-count', 'Nextico\Structure\Console\WosUpdateCitationsCount');
        $this->registerConsoleCommand('wos-copy-citations-count-to-es', 'Nextico\Structure\Console\WosUCopyCitationsCountToEs');
        $this->registerConsoleCommand('sync-imiscoe-expert-profiles', 'Nextico\Structure\Console\SyncImiscoeExpertProfiles');
        $this->registerConsoleCommand('create-imiscoe-profiles-user-accounts', 'Nextico\Structure\Console\CreateImiscoeProfilesUserAccounts');
        $this->registerConsoleCommand('restore-from-items-log', 'Nextico\Structure\Console\RestoreFromItemsLog');
        $this->registerConsoleCommand('import-scenarios-data', 'Nextico\Structure\Console\ImportScenariosData');
        $this->registerConsoleCommand('fix-encodings', 'Nextico\Structure\Console\FixEncodings');
        $this->registerConsoleCommand('update-horizon-alias', 'Nextico\Structure\Console\UpdateHorizonAlias');
        $this->registerConsoleCommand('update-items-horizon', 'Nextico\Structure\Console\UpdateItemsHorizon');
        $this->registerConsoleCommand('sync-items-from-elastic-search-to-db', 'Nextico\Structure\Console\SyncItemsFromElasticSearchToDb');
    }

    public function registerSettings()
    {
        return [
            // register layer 1 backend settings form
            'layer_one_settings' => [
                'label'       => 'Layer 1 Settings',
                'description' => 'Manage the advanced search query for Layer 1',
                'category'    => 'Content Database',
                'icon'        => 'icon-search',
                'class'       => 'Nextico\Structure\Models\LayerOneSettings',
                'order'       => 700,
                'permissions' => ['nextico.structure.settings']
            ],
        ];
    }

    public function registerFormWidgets()
    {
        return [

            'Backend\FormWidgets\CodeEditor' => [
                'label' => 'Code editor',
                'code'  => 'codeeditor'
            ],

            'Backend\FormWidgets\RichEditor' => [
                'label' => 'Rich editor',
                'code'  => 'richeditor'
            ],

            'Backend\FormWidgets\MarkdownEditor' => [
                'label' => 'Markdown editor',
                'code'  => 'markdown'
            ],

            'Backend\FormWidgets\FileUpload' => [
                'label' => 'File uploader',
                'code'  => 'fileupload'
            ],

            'Backend\FormWidgets\Relation' => [
                'label' => 'Relationship',
                'code'  => 'relation'
            ],

            'Backend\FormWidgets\DatePicker' => [
                'label' => 'Date picker',
                'code'  => 'datepicker'
            ],

            'Backend\FormWidgets\TimePicker' => [
                'label' => 'Time picker',
                'code'  => 'timepicker'
            ],

            'Backend\FormWidgets\ColorPicker' => [
                'label' => 'Color picker',
                'code'  => 'colorpicker'
            ],

            'Backend\FormWidgets\DataTable' => [
                'label' => 'Data Table',
                'code'  => 'datatable'
            ],

            'Backend\FormWidgets\RecordFinder' => [
                'label' => 'Record Finder',
                'code'  => 'recordfinder'
            ],

            'Backend\FormWidgets\Repeater' => [
                'label' => 'Repeater',
                'code'  => 'repeater'
            ],

            'Backend\FormWidgets\TagList' => [
                'label' => 'Tag List',
                'code'  => 'taglist'
            ]
        ];
    }

    /**
     * Register the Markup tags
     *
     * @return array
     */

    public function registerMarkupTags()
    {
        return [
            'filters' => [
                // build relative page urls, so we can have the same pages served on more domains
                'teamList' => [$this, 'teamList'],
            ],
        ];
    }

    public function teamList($list = [])
    {
        $teamList = [];

        if (!empty($list)) {
            $internalLinks = [];
            $avatars = [];

            $listIds = collect($list)->filter(function ($item) {
                return is_numeric(array_get($item, 1));
            })->map(function ($item) {
                return $item[1];
            })->toArray();

            if (!empty($listIds)) {
                $experts = ExpertModel::whereIn('id', $listIds)->get();
                foreach ($experts as $expert) {
                    $internalLinks[$expert->id] = $expert->profileUrl;
                    if($expert->avatar) {
                        $avatars[$expert->id] = $expert->avatar;
                    }
                }
            }

            foreach ($list as $item) {
                if (empty($item)) {
                    continue;
                }

                $expertData = [
                    'name' => $item[0],
                ];

                $code = array_get($item, 1);
                if ($code) {
                    // this is a local expert id, so we build the link to local profile 
                    if (is_numeric($code) && $url = array_get($internalLinks, $code)) {
                        $expertData['internalUrl'] = $url;
                        $expertData['avatar'] = array_get($avatars, $code);
                    } elseif (!is_numeric($code)) {
                        $expertData['externalUrl'] = $code;
                    }
                }
                $teamList[] = $expertData;
            }
        }
        return View::make('nextico.structure::team-list', compact('teamList'));
    }
}
