<?php namespace Nextico\Structure\Components;

use Auth;
use Cms\Classes\ComponentBase;
use Illuminate\Support\Facades\Config;
use Nextico\Structure\Classes\ItemsComponentBase;
use Nextico\Structure\Models\ItemBase as ItemBaseModel;
use Nextico\Structure\Models\Taxonomy as TaxonomyModel;
use Nextico\Structure\Classes\Search as SearchClass;
use System\Classes\CombineAssets;

class ItemDetail extends ItemsComponentBase
{

    public $item;
    public $esItem;
    public $languageName = '';

    public function componentDetails()
    {
        return [
          'name' => 'Item Detail Component',
          'description' => 'Allow serving item detail pages'
        ];
    }

    /**
     * Component core function to define components properties available for admins to set
     * @return array
     */
    public function defineProperties()
    {
        return [
            'slug' => [
                'title'             => 'Slug',
                'description'       => 'Slug of the item to show',
                'type'              => 'text',
                'required'          => true,
                'default'           => '',
            ],
            'id' => [
                'title'             => 'ID',
                'description'       => 'ID of the item to show',
                'type'              => 'text',
                'required'          => true,
                'default'           => '',
            ],
        ];
    }

    public function init() 
    {
        parent::init();

        $this->page['user'] = $user = Auth::getUser();
        if($user) {
            $this->page['userItems'] = $user->getUserItems();
            $this->page['userCanClaimItems'] = $user->canClaimItems();
            $this->page['userCanEditItems'] = $user->canEditItems();
            $this->page['userCanDeleteItems'] = $user->canDeleteItems();
        }
    }

    public function onRun()
    {
        parent::onRun();

        $slug = $this->property('slug');
        $id = $this->property('id');

        if ($slug && $id) {

            $jsAssets = [
                "~/plugins/nextico/structure/assets/js/items-processing.js"
            ];
            $this->addJs(CombineAssets::combine($jsAssets, base_path()));

            $searchClass = new SearchClass;
            $esItems = $searchClass->searchByIds([$id]);
            $esItem = array_get($esItems, 'hits.hits.0', []);

            if (!empty($esItem) && $slug == str_slug(strip_tags($esItem['_source']['title']))/** */) {

                $esItem['_source']['taxonomy_tree'] = TaxonomyModel::highlightActiveTaxonomyTreeIds($esItem['_source']['taxonomy_ids'], true);

                $esItem['_source']['type_name'] = ItemBaseModel::getTypeById($esItem['_source']['type'])['name'];

                $this->page['meta_title'] = $esItem['_source']['title'] = strip_tags($esItem['_source']['title']);

                $this->esItem = $esItem;

                $this->item = ItemBaseModel::with('users.expertProfile.avatar')
                    ->with('authors')
                    ->with('keywords')
                    ->find($id);

                if($this->item) {
                    if($this->item->language) {
                        $languages = Config::get('nextico.structure::language_codes');
                        $this->languageName = array_get($languages, $this->item->language);
                    }
                }
                // dd($this->item->keywords->toArray());
                return;
            }

        }

        return \Response::make($this->controller->run('404'), 404);
    }

    public function onItemClaim($callback = null)
    {
        return parent::onItemClaim('afterItemClaimProcessed');
    }

    public function onItemUnClaim($callback = null)
    {
        return parent::onItemUnClaim('afterItemUnClaimProcessed');
    }

    public function afterClaimProcess($action) 
    {
        $id = $this->property('id');
        $this->item = $item = ItemBaseModel::with('users.expertProfile.avatar')->find($id);

        return [
            '#item-experts-holder' => $this->renderPartial('@partials/_item-experts'), 
            '#claim-item-holder-' . $item->id => $this->renderPartial('@_' . $action . '-item', compact('item')), 
        ];
    }

    public function afterItemClaimProcessed() 
    {
        return $this->afterClaimProcess('unclaim');
    }

    public function afterItemUnClaimProcessed() 
    {
        return $this->afterClaimProcess('claim');
    }

}
