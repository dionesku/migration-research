<?php namespace Nextico\User;

use Backend\Models\User as BackendUser;
use October\Rain\Support\Facades\Config;
use Illuminate\Support\Facades\Event;
use System\Classes\PluginBase;
use RainLab\User\Models\User;
use Auth;

class Plugin extends PluginBase
{

    public function boot()
    {
        BackendUser::extend(function($model) {
            // check if the user is allowed to debug  
            $model->addDynamicMethod('canDebug', function() use ($model) { 
                $hasPermission = $model->hasPermission(['nextico.structure.debug']);
                return $hasPermission;
            });
        });

        // Extend all backend list usage
        Event::listen('backend.list.extendColumns', function($widget) {

            // Only for the User controller
            if (!$widget->getController() instanceof \RainLab\User\Controllers\Users) {
                return;
            }

            // Only for the User model
            if (!$widget->model instanceof \RainLab\User\Models\User) {
                return;
            }

            // Add an extra birthday column
            $widget->addColumns([
                'expert_profile' => [
                    'label' => 'Expert Profile', 
                    'align' => 'center', 
                    'sortable' => false, 
                    'type' => 'partial', 
                    'path' => '~/plugins/nextico/user/models/user/_expert-account-link.htm',
                ]
            ]);

            // Remove a Surname column
            $widget->removeColumn('surname');
        });

        User::extend(function($model) {

            // add the expertProfile to the hasOne relation
            $model->hasOne['expertProfile'] = 'Nextico\Structure\Models\Expert';

            // add items relation to belongsToMany relation 
            $model->belongsToMany['items'] = [
                'Nextico\Structure\Models\ItemBase',
                'table'    => 'nextico_structure_item_user',
                'pivotModel' => 'Nextico\Structure\Models\ItemUser',
                'key'      => 'user_id',
                'otherKey' => 'item_id', 
                'timestamps' => true,
            ];
            
            // this works for frontend registered users 
            // for backend, the group settings get overwritten by the ones submitted
            $model->bindEvent('model.afterCreate', function() use ($model) {

                $defaultUserGroups = Config::get('nextico.user::defaultUserGroups');
                //$groups = UserGroup::whereIn('id', $defaultUserGroups)->get();
                $model->groups()->sync($defaultUserGroups);
            });

            // check if the user allowed to claim items as an expert' 
            // the rule at the moment is that the user has an expert profile associated to their account  
            $model->addDynamicMethod('canClaimItems', function() use ($model) { 
                $expertProfile = $model->expertProfile;
                return !empty($expertProfile);
            });

            // check if the user is in group 'content-editors' 
            $model->addDynamicMethod('canEditItems', function() use ($model) { 
                // change to allow all users to edit items, as requested in the task list from May 2021 
                return true;

                // $modelGroups = $model->groups->keyBy('code');
                // return $modelGroups->has('content-editors');
            });

            // check if the user is in group 'deleters' 
            $model->addDynamicMethod('canDeleteItems', function() use ($model) { 
                $modelGroups = $model->groups->keyBy('code');
                return $modelGroups->has('deleters');
            });

            $model->addDynamicMethod('getUserItems', function() use ($model) { 
                $userItems = $model->items->keyBy('id')->toArray();
                return $userItems;
            });

        });
    }

    public function register()
    {
        $this->registerConsoleCommand('orcid-bulk-import', 'Nextico\User\Console\OrcidBulkImport');
    }

    public function registerComponents()
    {
        return [
            \Nextico\User\Components\OrcidAuth::class => 'orcidAuth',
            \Nextico\User\Components\OrcidIntegration::class => 'orcidIntegration',
            \Nextico\User\Components\ConfirmAccount::class => 'confirmAccount',
            \Nextico\User\Components\UpdateAccount::class => 'updateAccount',
        ];
    }

    public function registerSettings()
    {
    }


    public function registerMarkupTags()
    {
        return [
            'filters' => [],
            'functions' => [
                'userHasGroup' => function($allowedUserGroups = [])
                {
                    $isAuthenticated = Auth::check();

                    if ($isAuthenticated)
                    {
                        if (!empty($allowedUserGroups))
                        {
                            $userGroups = Auth::getUser()->groups->lists('code');
                            if (count(array_intersect($allowedUserGroups, $userGroups)))
                            {
                                return true;
                            }
                        }
                    }

                    return false;
                }
            ],
        ];
    }

}
