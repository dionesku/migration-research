<?php namespace Nextico\Structure\Components;

use Auth;
use Config;
use Illuminate\Support\Facades\Config as FacadesConfig;
use Nextico\Structure\Classes\ItemsComponentBase;
use Nextico\Structure\Models\Expert as ExpertModel;
use Nextico\Structure\Models\Taxonomy as TaxonomyModel;
use October\Rain\Support\Facades\Flash;
use Redirect;
use System\Classes\CombineAssets;

class ExpertForm extends ItemsComponentBase
{
    public $esClient;
    public $expertProfile;
    public $expert;
    public $taxonomiesTree;
    public $userId;
    public $roleTypes;
    
    public function componentDetails()
    {
        return [
          'name' => 'Expert Profile Form',
          'description' => 'Allow users to edit their expert profile'
        ];
    }

    public function init() 
    {
        $this->initComponentParams();

        $component = $this->addComponent(
            'Responsiv\Uploader\Components\ImageUploader',
            'imageUploader',
            ['deferredBinding' => true]
        );
    }

    public function onRun() 
    {
    
        $this->roleTypes = Config::get('nextico.structure::experts.expert_organisation_types', []);
        $this->addCss(CombineAssets::combine([
            '/plugins/nextico/structure/assets/scss/expert-profile.scss',
        ], base_path()));

        $this->addJs('/plugins/nextico/structure/assets/js/expert-form.js', 'core');

        
    }

    public function onSaveProfile() 
    {
        $expertProfileData = input('Expert');
        $expertProfileData['user_id'] = $this->userId;
        $expertProfileData['expert'] = 1;
        
        // if we unchecked the checkboxes, we won't have these keys in the array, so we need to manually set them to 0 
        $expertProfileData['accept_email_contact'] = array_get($expertProfileData, 'accept_email_contact') ? 1 : 0;
        $expertProfileData['accept_feature_on_other_platforms'] = array_get($expertProfileData, 'accept_feature_on_other_platforms') ? 1 : 0;

        // reset the numeric keys inside the roles array, to prevent json encode from removing non-consecutive elements 
        $expertProfileData['meta_data']['roles'] = array_values(array_get($expertProfileData, 'meta_data.roles', []));

        $this->expertProfile->fill($expertProfileData);

        if($this->expertProfile->save()) {
            $this->expertProfile->taxonomies()->sync(input('Expert.topics'));

            if(input('Expert.public') == 1) {
                Flash::success('Profile published!');

                // if the user just published their profile, redirect to the front profile, for a better UX
                return Redirect::to('/my-profile');
            }
            else {
                Flash::success('Profile saved!');
            }
            
            if($this->expertProfile->public) {
                return [
                    '.public-profile-alert-holder' => $this->renderPartial('@_published-profile-alert.htm'),
                ];
            }
            else {
                return [
                    '.public-profile-alert-holder' => $this->renderPartial('@_publish-profile-alert.htm'),
                ];
            }
        }
        else {
            Flash::error('There was an error saving the profile! Please try again!');
        }
    }

    public function initComponentParams() 
    {

        $user = Auth::getUser();

        if(empty($user)) {
            return Redirect::to('login');
        }

        $this->page['user'] = $user;

        $userId = $this->userId = $user->id;
        $expertProfileArray = [];

        $expertProfile = ExpertModel::where('user_id', $userId)->with('avatar')->first();
        
        if(empty($expertProfile)) {
            $expertProfile = new ExpertModel();
        }
        else {
            $this->initExpertProfile($expertProfile->id);
        }

        $this->expertProfile = $expertProfile;

        

        if(!empty($expertProfile)) {
            $expertProfileArray = $expertProfile->toArray();

            // reassign avatar as object
            $expertProfileArray['avatar'] = $expertProfile->avatar;

            // remove html tags from bio
            if(isset($expertProfileArray['biography'])) {
                $expertProfileArray['biography'] = strip_tags($expertProfileArray['biography']); 
            }

            if(!empty($expertProfile->taxonomies)) {
                // populate the expert topics data with the current taxonomies         
                $expertProfileArray['topics'] = $expertProfile->taxonomies->pluck('id')->toArray(); 
            }
        }

        $controllerClass = \Nextico\Structure\Controllers\Experts::class;
        
        // Build a back-end form with the context of ‘frontend’
        $formController = new $controllerClass();
        $formController->create('frontend');
        
        // Append the formController to the page
        $this->page['form'] = $formController;
        $this->page['formWidget'] = $formController->formGetWidget(); 
        
        if(!empty($expertProfile)) {
            $this->page['formWidget']->setFormValues($expertProfileArray);
        }

        //dd($expertProfile); 
        $this->page['expertProfile'] = $expertProfile;
        $this->page['expertProfileArray'] = $expertProfileArray;

        // get the taxonomies tree, keyed by type 
        $this->taxonomiesTree = TaxonomyModel::getTaxonomyTree();

        $this->page['configCountries'] = Config::get('nextico.structure::countries');
        
    }
        

     
}