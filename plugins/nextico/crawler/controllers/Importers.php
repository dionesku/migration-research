<?php
namespace Nextico\Crawler\Controllers;

use Backend\Classes\Controller;
use BackendMenu;
use Yaml;
use Config;
use Validator;
use ValidationException;
use Carbon\Carbon;
use DateTime;
use Box\Spout\Common\Type;
use Box\Spout\Reader\ReaderFactory;
use Nextico\Structure\Models\ItemBase as ItemBaseModel;
use Nextico\Crawler\Models\Importer as ImporterModel;
use Nextico\Crawler\Classes\BaseItemSaver;



class Importers extends Controller
{
    public $implement = [
        'Backend\Behaviors\ListController',
        'Backend\Behaviors\FormController',
    ];

    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';

    public $requiredPermissions = [
        'manage_importers',
    ];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Nextico.Crawler', 'main-menu-item', 'side-menu-item3');
    }

    public function onImportPreview($id = null, $importData = 'false')
    {
        $importerId   = post('importerId', null);
        $parseData    = post('parseData', 'true');
        $importData   = post('importData', $importData);
        $validateData = post('validateData', 'false');

        $ns_languageCodes = Config::get('nextico.structure::language_codes');

        if (is_null($id))
        {
            $id = $importerId;
        }

        $model = ImporterModel::find($id);

        $mappings = post('Importer.mappings', $model->mappings);
        $items = [];

        if (!empty($mappings))
        {
            // $languages = array_flip(Config::get('nextico.structure::language_codes'));
            $itemBaseModel = new ItemBaseModel();
            $languages = array_flip($itemBaseModel->getLanguageOptions());

            
            $importFilePath = $model->import_file->getLocalPath();

            $reader = ReaderFactory::create(Type::XLSX);
            $reader->open($importFilePath);

            $currentRowNumber = 1;
            $headerRow = [];
            $contentRows = [];

            foreach ($reader->getSheetIterator() as $sheet)
            {
                foreach ($sheet->getRowIterator() as $row)
                {
                    if ($currentRowNumber == 1)
                    {
                        $headerRow = $row;
                    }
                    else
                    {
                        $contentRows[] = $row;
                    }
                    $currentRowNumber++;
                }
            }

            $validator = new Validator();

            if (!empty($contentRows))
            {
                $itemTypes = [];
                if ($parseData == 'true' && $importData == 'false')
                {
                    $itemTypes = Config::get('nextico.structure::item_types');
                }

                foreach ($contentRows as $rowNumber => $contentRow)
                {
                    $item = [];

                    $item['type'] = !empty($itemTypes) ? $itemTypes[$model->items_type]['name'] : $model->items_type;

                    foreach ($mappings as $k => $v)
                    {
                        $k = str_replace('db_', '', $k);

                        // just for fun
                        // if (!in_array($k, ['online_publication_date']))
                        // {
                        //     continue;
                        // }

                        if (isset($contentRow[$v]))
                        {
                            // do some clean-up on this dirty string

                            if (is_object($contentRow[$v]) && in_array($k, ['online_publication_date']))
                            {
                                $fieldContent = trim($contentRow[$v]->format('Y-m-d'));
                            }
                            else
                            {
                                $fieldContent = trim($contentRow[$v]);
                            }
                            $fieldContent = ($fieldContent == '-' ? '' : $fieldContent);

                            if ($k == 'title')
                            {
                                $fieldContent = !empty($fieldContent) ? $fieldContent : null;
                            }
                            elseif ($k == 'original_title')
                            {
                                $fieldContent = !empty($fieldContent) ? $fieldContent : null;
                            }
                            elseif ($k == 'keywords')
                            {
                                $keywords = array_filter(explode(',', mb_strtolower($fieldContent)));
                                $fieldContent = collect($keywords)->map(function($item, $key) {
                                    return trim($item);
                                })->toArray();
                            }
                            elseif ($k == 'book_type')
                            {
                                $bt = [];
                                if ($parseData == 'true' && $importData == 'false')
                                {
                                    $bt = Config::get('nextico.structure::book_types');
                                }

                                if (stripos($fieldContent, 'Monograph') !== false)
                                {
                                    $fieldContent = (!empty($bt) ? $bt[1] : 1);
                                }
                                elseif (stripos($fieldContent, 'Edited Volume') !== false)
                                {
                                    $fieldContent = (!empty($bt) ? $bt[2] : 2);
                                }
                            }
                            elseif ($k == 'authors')
                            {
                                $er = [];
                                if ($parseData == 'true' && $importData == 'false')
                                {
                                    $er = Config::get('nextico.structure::items_entities_roles');
                                }

                                $et = [];
                                if ($parseData == 'true' && $importData == 'false')
                                {
                                    $et = Config::get('nextico.structure::entity_types');
                                }

                                $authors = array_filter(array_map('trim', explode(';', $fieldContent)));

                                $fieldContent = collect($authors)->map(function($author) use ($er, $et)
                                {
                                    $authorParts = array_map('trim', explode(',', $author));
                                    $entity_role = 2; // Author
                                    if (stripos($authorParts[2], 'first') !== false) {
                                        $entity_role = 1; // First Author
                                    }
                                    elseif (stripos($authorParts[2], 'author') !== false && stripos($authorParts[2], 'first') === false) {
                                        $entity_role = 2; // Author
                                    }
                                    elseif (stripos($authorParts[2], 'editor') !== false) {
                                        $entity_role = 3; // Editor
                                    }
                                    elseif (stripos($authorParts[2], 'editor') !== false) {
                                        $entity_role = 4; // Translator
                                    }

                                    if (!empty($er)) {
                                        $entity_role = $er[$entity_role];
                                    }

                                    // This is a person
                                    if (!empty($authorParts[0]) && !empty($authorParts[1]) && $authorParts[3] == 1) {
                                        return [
                                            'first_name' => $authorParts[0],
                                            'last_name' => $authorParts[1],
                                            'type' => (!empty($et) ? $et[1] : 1),
                                            'entity_role' => $entity_role,
                                            'pivot' => [
                                                'entity_role' => $entity_role,
                                            ],
                                        ];
                                    }
                                    // This is an organisation
                                    elseif (!empty($authorParts[0]) && $authorParts[3] == 2) {
                                        return [
                                            'organisation_name' => $authorParts[0],
                                            'url' => $authorParts[1],
                                            'type' => (!empty($et) ? $et[2] : 2),
                                            'entity_role' => $entity_role,
                                            'pivot' => [
                                                'entity_role' => $entity_role,
                                            ],
                                        ];
                                    }
                                })->toArray();

                                $fieldContent = array_filter($fieldContent);
                            }
                            elseif ($k == 'access_type')
                            {
                                $at = [];
                                if ($parseData == 'true' && $importData == 'false')
                                {
                                    $at = Config::get('nextico.structure::access_types');
                                }
                                $fieldContent = stripos($fieldContent, 'open') !== false ? (!empty($at) ? $at[1] : 1) : (!empty($at) ? $at[2] : 2);
                            }
                            elseif ($k == 'language')
                            {
                                $fieldContent = isset(array_flip($ns_languageCodes)[$fieldContent]) ? array_flip($ns_languageCodes)[$fieldContent] : NULL;
                                if ($parseData == 'true' && $importData == 'false')
                                {
                                    $fieldContent = $ns_languageCodes[$fieldContent];
                                }
                            }
                            elseif (in_array($k, ['online_publication_date']))
                            {
                                $fieldContent = str_ireplace(['/', '.', ' '], ['-', '-', ''], $fieldContent);
                                // if (Validator::make([$fieldContent], ['date'])->fails())
                                if (!empty($fieldContent) && !Carbon::hasFormat($fieldContent, 'Y') && !Carbon::hasFormat($fieldContent, 'Y-m-d'))
                                {
                                    if ($validateData == 'true') {
                                        throw new ValidationException([$k => 'Is something wrong with the value from field "' . $k . '" at row ' . ($rowNumber + 1) . ' or is not a valid date.']);
                                    }
                                    $fieldContent = null;
                                    \Flash::error('Is something wrong with the value from field "' . $k . '" at row ' . ($rowNumber + 1) . ' or is not a valid date!');
                                }
                            }
                            elseif (in_array($k, ['url', 'publisher_url']))
                            {
                                if ($validator::make([$fieldContent], ['url'])->fails())
                                {
                                    if ($validateData == 'true') {
                                        throw new ValidationException([$k => 'Is something wrong with the value from field "' . $k . '" at row ' . ($rowNumber + 1) . '.']);
                                    }
                                    $fieldContent = null;
                                    \Flash::error('Is something wrong with the value from field "' . $k . '" at row ' . ($rowNumber + 1) . '!');
                                }
                            }

                            $item[$k] = $fieldContent;
                        }
                        else
                        {
                            $item[$k] = null;
                        }

                    }
                    $items[] = $item;
                }
            }
        }

        $res['total_items'] = count($items);
        $res['items']       = $items;

        if ($parseData == 'true' && $importData == 'false')
        {
            $this->onPreviewCrawledItems($importerId);

            return [
                '#data-preview-holder'          => self::makePartial('data-preview', compact('res')),
                '#items-crawled-preview-holder' => self::makePartial('items-crawled-preview'),
            ];
        }
        else
        {
            return $res;
        }
    }

    public function onImportData($importerId = null, $isConsole = false, $bar = null)
    {
        ini_set('max_execution_time', 3600);
        ini_set('memory_limit', '1G');

        $importerId = post('importerId', $importerId);

        if($importerId)
        {
            $importerModel = ImporterModel::find($importerId);
        }

        $config = $importerModel->toArray();

        $res = $this->onImportPreview($importerId, 'true');

        $isConsole && $bar && $bar->start(count($res['items']));

        try
        {
            $itemSaver = new BaseItemSaver();
            foreach ($res['items'] as $itemData)
            {
                if (!empty($itemData))
                {
                    if (isset($importerModel))
                    {
                        $itemData['crawler_id'] = $importerModel->id;
                        // source_type=0 means crawler
                        // source_type=1 means manual submission
                        $itemData['source_type'] = 0;
                    }

                    // if we want to force all items from this crawler to layer_1
                    if (array_get($config['params'], 'force_layer_1') == 1)
                    {
                        // we need to set manual_submission=1 as well, otherwise the ElasticSearch query will override this
                        $itemData['manual_submission'] = 1;
                        $itemData['layer_1'] = 1;
                    }

                    $itemSaver->saveItem($itemData);

                    $isConsole && $bar && $bar->advance();
                }
            }
        }
        catch (Exception $ex)
        {
            dd($ex->getMessage());
        }

        if($isConsole) {
            $isConsole && $bar && $bar->finish();
            
            return count($res['items']);
        }
        else {
            $this->onPreviewCrawledItems($importerId);

            return [
                '#data-preview-holder' => self::makePartial('data-preview', compact('res')),
                '#items-crawled-preview-holder' => self::makePartial('items-crawled-preview'),
            ];
        }
        
    }

    public function onPreviewCrawledItems($id = null)
    {
        if ($id > 0)
        {
            $config = $this->makeConfig('$/nextico/crawler/models/importer/item-columns.yaml');
            $config->model = new ItemBaseModel();
            $config->recordsPerPage = 20;

            $widget = $this->makeWidget('\Backend\Widgets\Lists', $config);

            $widget->bindEvent('list.extendQuery', function($query) use ($id) {
                $query->where('crawler_id', $id);
            });

            $widget->bindToController();
            $this->vars['widget'] = $widget;
        }
    }

    public function onDeleteCrawledItems()
    {
        $importerId = post('importerId');

        if ($importerId > 0)
        {
            $items = ItemBaseModel::where('crawler_id', $importerId)->get();
            foreach ($items as $item)
            {
                // $item->forceDelete(); // hard delete
                $item->delete(); // soft delete
            }

            $this->onPreviewCrawledItems($importerId);

            return [
                '#items-crawled-preview-holder' => self::makePartial('items-crawled-preview'),
            ];
        }
    }

    /**
     * Extend the article forms to allow the content sections to select geo targetting for the US states
     */
    public function formExtendFields($form, &$fields)
    {
        if ($form->context == 'update' && !$form->isNested)
        {
            $currentRowNumber = 1;
            $headerRow = [];
            $contentRows = [];

            $model = $form->model;

            if (!is_null($model->import_file))
            {
                $importFilePath = $model->import_file->getLocalPath();

                $reader = ReaderFactory::create(Type::XLSX);
                $reader->open($importFilePath);

                foreach ($reader->getSheetIterator() as $sheet)
                {
                    foreach ($sheet->getRowIterator() as $row)
                    {
                        if ($currentRowNumber == 1)
                        {
                            $headerRow = $row;
                        }
                        else
                        {
                            $contentRows[] = $row;
                        }
                        $currentRowNumber++;
                    }
                }
            }

            $fields['items_type']->disabled = true;
            $fields['import_file']->disabled = true;

            $tabData = [
                'mappings' => [
                    'label' => 'Map Database fields to XLS columns',
                    'span' => 'full',
                    'type' => 'nestedform',
                    'tab' => 'Mappings',
                    'dependsOn' => [
                        'items_type',
                    ],
                ],
            ];

            // get the fields we want to map
            $itemFields = $model->itemFields;

            $selectedItemTypeId = post('Importer.items_type', $fields['items_type']->value);
            $itemModelName = ItemBaseModel::getModelName($selectedItemTypeId);

            $itemModelConfig = Yaml::parseFile(base_path() . '/plugins/nextico/structure/models/' . strtolower($itemModelName) . '/fields.yaml');

            $itemModelFields = array_keys($itemModelConfig['tabs']['fields']);
            $itemModelFields[] = 'authors';
            $itemModelFields[] = 'taxonomy_topics';

            $form->addTabFields([
                'params[force_layer_1]' => [
                    'tab' => 'Settings',
                    'label' => 'Force Layer 1',
                    'commentAbove' => 'If checked, all items imported by this crawler will be forcefuly assigned Layer 1, regardless the matching against Layer 1 query',
                    'type' => 'checkbox',
                ]
            ]);

            $selectedModelTypeFields = array_intersect($itemFields, $itemModelFields);

            foreach ($selectedModelTypeFields as $itemField)
            {
                $sectionsFields['db_' . $itemField] = [
                    'label' => strtoupper(str_replace('_', ' ', $itemField)),
                    'span' => 'left',
                    'type' => 'dropdown',
                    'options' => $headerRow,
                    'emptyOption' => '-'
                ];
            }

            $tabData['mappings']['form']['fields'] = $sectionsFields;

            // add the new dynamic mappings fields
            $form->addTabFields($tabData);

            $this->onPreviewCrawledItems($model->id);
        }
    }


}
