<?php namespace Nextico\Structure\Components;

use RainLab\User\Facades\Auth;
use October\Rain\Exception\ApplicationException;
use Config;
use Cms\Classes\ComponentBase;
// use Nextico\Structure\Models\Taxonomy as TaxonomyModel;
// use Nextico\Structure\Models\IntegrationTaxonomy as IntegrationTaxonomyModel;
use Nextico\Structure\Models\TaxonomyConfig as TaxonomyConfigModel;
use Nextico\Elasticsearch\Classes\EsItems;
use Nextico\Structure\Models\ItemBase;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Log;
use October\Rain\Support\Facades\Flash;

/**
 * Display a list of saved configs for a taxonomy 
 */
class TaxonomyConfigsList extends ComponentBase
{
    
    
    public $taxonomiesTree;
    public $user;
    
    public function componentDetails()
    {
        return [
          'name' => 'Taxonomy Configs List',
          'description' => 'Display a list of existing configs for a given taxonomy'
        ];
    }
    
    /**
     * Component core function to define components properties available for admins to set
     * @return array
     */
    public function defineProperties()
    {
        return [
            'id' => [
                'title' => 'Item ID',
                'description' => 'Select an id to display the details page and items list for that taxonomy',
                'type' => 'text',
                'required' => false,
                'default' => '',
            ],
            'modelClass' => [
                'title' => 'Model class',
                'description' => 'Select the model class',
                'type' => 'dropdown',
                'required' => true,
                'default' => 'Nextico\\Structure\\Models\\Taxonomy',
            ],
            'isDev' => [
                'title' => 'Wheather the page is a dev page or live page',
                'type' => 'checkbox',
                'required' => false,
                'default' => true,
            ],
        ];
    }

    public function getModelClassOptions()
    {
        return [
            'Nextico\\Structure\\Models\\Taxonomy' => 'Migration Research',
            'Nextico\\Structure\\Models\\IntegrationTaxonomy' => 'Integration Practices',
        ];
    }

    // ran on every component call 
    public function init() 
    {
        // Returns the signed in user
        $user = Auth::getUser();
        
        if (empty($user)) 
        {
            return Redirect::to('/login', 302);
        }
        
        $this->user = $this->page['user'] = $user;
        
        $id = $this->property('id');
        $isDev = $this->property('isDev');
        
        $this->page['hasType'] = stripos($this->property('modelClass'), 'IntegrationTaxonomy') !== false ? 0 : 1;

        $this->page['selectedTaxonomy'] = null;

        // find if the user is moderator 
        $moderator = $this->user->groups()->where('id', 3)->get()->toArray();
        $this->page['moderatorUser'] = empty($moderator) ? false : true;

        if ($id)
        {
            // $selectedTaxonomy = TaxonomyModel::where('id', $id)->first();
            $selectedTaxonomy = $this->property('modelClass')::where('id', $id)->first();

            if (!empty($selectedTaxonomy))
            {
                $baseQuery = TaxonomyConfigModel::where('taxonomy_id', $id)->with('user')->orderBy('created_at', 'DESC');
                
                //  if the user is not moderator, get only their configs, not all 
                if (!$this->page['moderatorUser']) 
                {
                    $baseQuery->where('user_id', $this->user->id);
                }
                $taxonomyConfigs = $baseQuery->get()->toArray();
                
                $this->page['selectedTaxonomy'] = $selectedTaxonomy;
                
                foreach ($taxonomyConfigs as $k => $v) 
                {
                    $hashString = $v['config_data']['hashData']['hashString'];
                    $hashStringArray = explode(' // ', $hashString);
                    foreach ($hashStringArray as $kk => $vv) 
                    {
                        // for the query, remove the pipes from the string, between keywords 
                        if ($kk == 0) 
                        {
                            $vv = str_replace(' | ', ' ', $vv);
                        }
                        $hashStringArray[$kk] = ucfirst($vv);
                    }
                    $taxonomyConfigs[$k]['hashStringArray'] = $hashStringArray;
                }
                $this->page['taxonomyConfigs'] = $taxonomyConfigs;
                
                return true;
            }
        } 

        return \Response::make($this->controller->run('404'), 404);
    }
  
    // ran once on page load 
    public function onRun()
    {
        
    }
    

  
}