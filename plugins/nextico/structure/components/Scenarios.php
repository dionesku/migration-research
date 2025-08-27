<?php namespace Nextico\Structure\Components;

use October\Rain\Support\Facades\Config;
use Cms\Classes\ComponentBase;
use Illuminate\Support\Facades\Input;
use Nextico\Structure\Classes\Scenarios as ScenariosClass;
use System\Classes\CombineAssets;


class Scenarios extends ComponentBase
{

    public $esClient;
    public $dataStructure;
    public $inputParams;
    public $selectedParams;

    public function componentDetails()
    {
        return [
          'name' => 'Scenarios component',
          'description' => 'Allow users analyse scenarios data'
        ];
    }

    public function init() 
    {
        parent::init();
    }

    public function onRun()
    {
        
        $jsAssets = [
            // we need to add these to the layout so we can load it unminified, since the minifier crashes at the inline comments 
            // "~/plugins/nextico/structure/assets/js/d3js/d3.v4-no-comments.js", 
            "~/plugins/nextico/structure/assets/js/d3js/d3-scale-chromatic.v1.min.js", 
            "~/plugins/nextico/structure/assets/js/scenarios-form.js",
            "~/plugins/nextico/structure/assets/js/scenarios-charts.js",
        ];
        $this->addJs(CombineAssets::combine($jsAssets, base_path()));        

        $cssAssets = [
            "~/plugins/nextico/structure/assets/scss/scenarios-charts.scss",
        ];
        $this->addCss(CombineAssets::combine($cssAssets, base_path()));

        $this->onSearch();

        parent::onRun();
    }

    public function onSearch()
    {
        $scenariosClass = new ScenariosClass();

        $reset = input('reset', false);

        if($reset) {
            // keep only the query if we reset the filters
            $inputParams =  Input::only('waves', 'types', 'variables');
        }
        else {
            $inputParams = input();
        }

        $inputParams['waves'] = array_get($inputParams, 'waves', 2);
        $inputParams['types'] = array_get($inputParams, 'types', 2);
        $inputParams['variables'] = array_get($inputParams, 'variables', 1);

        // different param groups 
        $scenariosDataStructure = Config::get('nextico.structure::scenarios.dataStructure'); 
        $scenariosDataStructure['variables'] = $scenariosDataStructure['types'][$inputParams['types']]['variables'];

        // In the expert-characteristics, do not display the selection of the following values:
        // a) Stakeholder – “other”
        unset($scenariosDataStructure['expert_groups'][2]); 


        $this->page['scenariosDataStructure'] = $scenariosDataStructure;
        
        $this->page['chartsData'] = $scenariosClass->getAdvancedSearchResults($inputParams);
        $this->page['inputParams'] = $inputParams;

        $this->page['selectedTypeVariableConfig'] = $scenariosClass->getTypeVariableConfig($inputParams);

        return [
            '#scenarios-violin-chart-holder' => $this->renderPartial('@partials/_charts-init'),
            '#sidebar-form-holder' => $this->renderPartial('@_scenarios-form'),
            '.scenarios-charts-title-holder' => $this->page['selectedTypeVariableConfig']['label'],
            '.scenarios-charts-subtitle-holder' => $this->page['selectedTypeVariableConfig']['subtitle'],
            '.scenarios-charts-unit-holder' => ucwords($this->page['selectedTypeVariableConfig']['unit']),
            '.scenarios-charts-footer-holder' => $this->renderPartial('@partials/_scenarios-chart-footer'),
        ];

    }

}