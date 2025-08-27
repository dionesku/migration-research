<?php namespace Nextico\Structure\Classes;

use App;
use Auth;
use Cms\Classes\ComponentBase;
use Flash;
use October\Rain\Exception\ValidationException;
use Illuminate\Pagination\LengthAwarePaginator;
use Nextico\Elasticsearch\Classes\EsItems;
use Nextico\Structure\Classes\Search as SearchClass;
use Nextico\Structure\Models\Expert as ExpertModel;
use Nextico\Structure\Models\ItemBase as ItemBaseModel;
use Nextico\Structure\Models\ItemLog as ItemLogModel;
use Nextico\Structure\Models\Taxonomy as TaxonomyModel;
use Request;
use Response;

class ItemsComponentBase extends ComponentBase
{  
    public function init() 
    {
        parent::init();
        $this->checkAuthorization();
    }

    public function onRun() 
    {
        parent::onRun();
    }

    public function componentDetails() {}

    public function checkAuthorization() 
    {
        $this->page['user'] = Auth::getUser(); 

        if($this->page['user']) {
            
            $user = $this->page['user'];

            $this->page['userItems'] = $user->getUserItems();
            $this->page['userCanClaimItems'] = $user->canClaimItems();
            $this->page['userCanEditItems'] = $user->canEditItems();
            $this->page['userCanDeleteItems'] = $user->canDeleteItems();
        } 
    }

    public function notAuthorized() 
    {
        return Response::make([
            'status' => 403, 
            'error' => 'Not authorized!',
        ], 403);
    }

    public static function getTypeById($typeId) 
    {    
        return SearchClass::getTypeById($typeId);
    }

    /**
     * Load the taxonomy tree for a given item 
     * and display it in a modal window 
     */
    public function onLoadItemTaxonomy() 
    {
        $itemId = post('id');

        if($itemId) {
            $esClient = EsItems::instance('items', 'item')->esClient;

            $item = $esClient->get([
                'index' => 'items',
                'type' => 'item',
                'id' => $itemId,
            ]);

            if(!empty($item)) {

                $item['_source']['taxonomy_tree'] = TaxonomyModel::highlightActiveTaxonomyTreeIds($item['_source']['taxonomy_ids'], true);

                return [
                    '#taxonomy-modal-holder' => $this->renderPartial('@_taxonomy-modal', compact('item')), 
                ];
            }
        }
        
    }

    public function onItemClaim($callback = null) 
    {
        $itemId = post('id');

        $this->checkAuthorization();

        if(!$this->page['user']) {
            return $this->notAuthorized();
        }

        if(!empty($itemId)) {
            // get the current frontend user 
            $user = $this->page['user'];

            if($user->canClaimItems()) {

                $item = ItemBaseModel::find($itemId);
                if(!empty($item)) {
                    $itemUsers = $item->users->pluck('id', 'id')->toArray();
                    $itemUsers[$user->id] = $user->id;
                    $item->users()->sync($itemUsers);

                    Flash::success('Item successfully claimed!');
                    trace_log([
                        'action' => 'item_claimed',
                        'item_id' => $itemId, 
                        'user_id' => $user->id, 
                        'status' => 'success',
                    ]);

                    // allow the child classes to pass in their own callable methods for return
                    if(is_callable([$this, $callback])) {
                        return $this->{$callback}();
                    }
                    else {
                        return [
                            '#claim-item-holder-' . $item->id => $this->renderPartial('@_unclaim-item', compact('item')), 
                        ];
                    }
                }
                else {
                    $message = 'The specified item does not exist!';
                }
            } 
            else {
                $message = 'You don\'t have permission to claim items!';
            }           
        }
        else {
            $message = 'You must specify an item ID!';
        }

        Flash::error($message);

        return [
            'status' => 'error',
            'message' => $message
        ];
    }

    public function onItemUnClaim($callback = null) 
    {
        $itemId = post('id');
        $this->checkAuthorization();

        if(!$this->page['user']) {
            return $this->notAuthorized();
        }
        
        if(!empty($itemId)) {
            // get the current frontend user 
            $user = $this->page['user'];

            if($user->canClaimItems()) {

                $item = ItemBaseModel::find($itemId);
                if(!empty($item)) {

                    $item->users()->remove($user);

                    Flash::success('Item successfully un-claimed!');
                    trace_log([
                        'action' => 'item_unclaimed',
                        'item_id' => $itemId, 
                        'user_id' => $user->id, 
                        'status' => 'success',
                    ]);

                    // allow the child classes to pass in their own callable methods for return
                    if(is_callable([$this, $callback])) {
                        return $this->{$callback}();
                    }
                    else {
                        return [
                            '#claim-item-holder-' . $item->id => $this->renderPartial('@_claim-item', compact('item')), 
                        ];
                    }
                }
                else {
                    $message = 'The specified item does not exist!';
                }
            } 
            else {
                $message = 'You don\'t have permission to claim items!';
            }           
        }
        else {
            $message = 'You must specify an item ID!';
        }

        Flash::error($message);

        return [
            'status' => 'error',
            'message' => $message
        ];
    }

    public function onItemDelete() 
    {
        $itemId = post('id');
        $this->checkAuthorization();

        if(!$this->page['user']) {
            return $this->notAuthorized();
        }

        if(!empty($itemId)) {
            // get the current frontend user 
            $user = $this->page['user'];
            $itemIds = $this->getUserSubmittedItemIds($user->id);

            if($user->canDeleteItems() || in_array($itemId, $itemIds)) {

                $item = ItemBaseModel::find($itemId);
                if(!empty($item)) {
                    $item->delete();

                    Flash::success('Item ' . $itemId . ' <br><strong>' . $item->title . '</strong><br> deleted successfully');
                    trace_log([
                        'action' => 'item_deleted',
                        'item_id' => $itemId, 
                        'deleter_id' => $user->id, 
                        'status' => 'success',
                    ]);

                    return [
                        'status' => 'success',
                        'message' => 'Item deleted successfully',
                    ];
                }
                else {
                    $message = 'The specified item does not exist!';
                }
            } 
            else {
                $message = 'You don\'t have permission to delete items!';
            }           
        }
        else {
            $message = 'You must specify an item ID!';
        }

        Flash::error($message);

        return [
            'status' => 'error',
            'message' => $message
        ];
    }

    public function getUserSubmittedItemIds($userId) 
    {
        $frontendTypes = ItemBaseModel::getTypesFrontend()->pluck('id')->toArray();
        
        $itemIds = ItemLogModel::where('user_id', $userId)
            ->select('item_id')
            ->whereIn('type_id', $frontendTypes)
            ->groupBy('item_id')
            //->limit(10)
            ->get()
            ->pluck('item_id')
            ->toArray();

        return $itemIds;
    }

    public function getUserSubmittedItems($userId, $page = 1, $size = 100, $sortingType = 'id', $sortingDirection = 'desc') 
    {
        $itemIds = $this->getUserSubmittedItemIds($userId);

        if(!empty($itemIds)) {
            $searchClass = new SearchClass;
            $result = $searchClass->searchByIds($itemIds, $page, $size, $sortingType, $sortingDirection);

            $this->page['items'] = $result['hits']['hits'];
            $this->page['isSearchList'] = true;
            $this->page['totalResults'] = $result['hits']['total'];
            $this->page['resultsStart'] = ($page - 1) * $size + 1;

            $paginator = new LengthAwarePaginator([], min($this->page['totalResults'], (50000 - $size)), $size, $page, []);
            $paginator->setPath('/my-submissions');
            $this->page['paginator'] = $paginator;

            if(Request::ajax()) {
                return [
                    '#search-results-holder' => $this->renderPartial('@_list-view'), 
                ];
            }
            
        }        
    }

    protected function initExpertProfile($id = null) 
    {
        if(empty($id)) {
            $id = $this->property('id');
        }
        
        if($id) {
            $this->viewType = 'detail';
            $this->expert = ExpertModel::local()->find($id);

            if(!empty($this->expert)) {

                if(!$this->expert->public && (!$this->page['user'] || $this->page['user']->id != $this->expert->user_id)) {
                    $this->expert = null; 
                    return false;
                }

                if($this->page['user']) {
                    $user = $this->page['user'];
                    $this->page['isCurrentUserProfile'] = $user->id == $this->expert->user_id;
                    $this->page['userCanClaimItems'] = $this->page['isCurrentUserProfile'] && $user->canClaimItems();
                    $this->page['userCanEditItems'] = $user->canEditItems();
                    $this->page['userCanDeleteItems'] = $user->canDeleteItems();
                }
            }
        }
    }

    public function onPublishProfile() 
    {
        $this->initExpertProfile();
        if(!empty($this->expert)) {

            if(empty($this->expert->first_name)) {
                throw new ValidationException([
                    'first_name' => 'First Name is required',
                ]);
            }
            if(empty($this->expert->last_name)) {
                throw new ValidationException([
                    'last_name' => 'Last Name is required',
                ]);
            }

            $this->expert->public = 1;
            $this->expert->save();

            Flash::success('Profile published!');

            return [
                '.public-profile-alert-holder' => '', //$this->renderPartial('@_published-profile-alert.htm'),
            ];

        }
        else {
            Flash::error('Invalid expert profile!');
        }
    }

    public function onUnpublishProfile() 
    {
        $this->initExpertProfile();
        if(!empty($this->expert)) {
            $this->expert->public = 0;
            $this->expert->save();

            Flash::warning('Profile unpublished!');

            return [
                '.public-profile-alert-holder' => $this->renderPartial('@_publish-profile-alert.htm'),
            ];

        }
        else {
            Flash::error('Invalid expert profile!');
        }
    }

    public function getPageSize()
    {
        $size = $this->property('perPage');
        return $size;
    }

    public function getCurrentPage() {
        $currentPage = intval(input('page', 1));
        $currentPage = $currentPage < 1 ? 1 : $currentPage;
        return $currentPage;
    }
       
}