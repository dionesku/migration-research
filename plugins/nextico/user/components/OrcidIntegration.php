<?php
namespace Nextico\User\Components;

use Auth;
use Cms\Classes\ComponentBase;
use GuzzleHttp\Client as GuzzleClient;
use Cache;
use Carbon\Carbon;
use Config;
use Flash;
use GuzzleHttp\Exception\GuzzleException;
use System\Classes\CombineAssets;
use Nextico\Structure\Classes\Search as SearchClass;
use Nextico\Structure\Models\ItemBase as ItemBaseModel;
use Nextico\Structure\Models\ItemImportLog as ItemImportLogModel;
use Nextico\Structure\Models\Expert as ExpertModel;
use Nextico\Structure\Models\OrcidLog as OrcidLogModel;
use Session;

class OrcidIntegration extends ComponentBase
{

    public $user;
    public $error;
    public $showModal;
    public $expertsComponent;
    public $bulkImport = false;

    public function componentDetails()
    {
        return [
            'name' => 'ORCID integration component',
            'description' => 'Allow users to retrieve and import their ORCID data'
        ];
    }

    public function init($bulkImport = false)
    {
        parent::init();

        $this->bulkImport = $bulkImport;

        if (!$this->bulkImport) {
            $this->expertsComponent = $this->addComponent(
                'Nextico\Structure\Components\Experts',
                'expertsComponent',
                [
                    'id' => null,
                ]
            );
        }
    }


    public function onRun()
    {
        parent::onRun();

        $this->user = Auth::getUser();

        // Session::put('lastAutoOpenedOrcidModal', Carbon::now()->subYears(1)->toDateTimeString());

        $lastAutoOpenedOrcidModal = Session::get('lastAutoOpenedOrcidModal', Carbon::now()->subYears(1)->toDateTimeString());

        if ($this->user) {
            $jsAssets = ["~/plugins/nextico/user/assets/js/orcid-integration.js",];
            $this->addJs(CombineAssets::combine($jsAssets, base_path()));

            if (Carbon::now()->diffInDays($lastAutoOpenedOrcidModal) > 14) {
                $this->showModal = 'true';
                Session::put('lastAutoOpenedOrcidModal', Carbon::now()->toDateTimeString());
            } else {
                $this->showModal = 'false';
            }
        }
    }

    /**
     * Use the ORCID iD to retrieve user record from ORCID Public API 
     * 
     * @param string $orcidId the orcid id obtained from ORCID API after the authorization process 
     * @param bool $returnData return the $data array rather than the partials array 
     * 
     * @return array user record data from ORCID 
     */
    public function onRequestOrcidRecord($returnData = false)
    {
        // Albert Kraler: https://pub.orcid.org/v3.0/0000-0003-3172-9542/record
        // Peter Scholten: https://pub.orcid.org/v3.0/0000-0001-5745-9531/record 

        $orcidId = $this->validateOrcidId(input('expert-orcid-id'));
        $data = [];
        $userId = Auth::getUser()->id;

        if ($orcidId !== false) {
            $data = $this->getOrcidDataByOrcidId($orcidId);
        } else {
            $data['errorMessage'] = 'Invalid ORCID ID! <br>Your ORCID ID should be in the format 0000-0000-0000-0000';
        }

        if (array_get($data, 'errorMessage')) {
            trace_log([
                'user_id' => $userId,
                'orcid_id' => $orcidId,
                'action' => 'ORICD RECORD PREVIEW',
                $data['errorMessage'],
            ]);

            OrcidLogModel::create([
                'user_id' => $userId,
                'operation' => 'preview_orcid_record',
                'data' => [
                        'orcid_id' => $orcidId,
                        'status' => 'error',
                        'error_message' => $data['errorMessage'],
                    ],
            ]);

            return [
                '#orcid-preview-holder' => $this->renderPartial('@partials/_orcid-record-preview.htm', compact('data')),
            ];
        }

        OrcidLogModel::create([
            'user_id' => $userId,
            'operation' => 'preview_orcid_record',
            'data' => [
                    'orcid_id' => $orcidId,
                    'status' => 'success',
                    'data' => $data,
                ],
        ]);

        return [
            '#orcid-modal-content-holder' => $this->renderPartial('@partials/_orcid-record-preview.htm', compact('data', 'orcidId')),
        ];

    }

    public function onImportOrcidRecord($userId = null, $context = 'frontend')
    {


        $orcidId = $this->validateOrcidId(input('expert-orcid-id'));

        if ($userId) {
            $user = Auth::findUserById($userId);
        } else {
            $user = Auth::getUser();
            $userId = $user->id;
        }

        if ($user && !$orcidId) {
            $orcidLink = array_get($user->expertProfile->meta_data, 'orcid');
            $orcidId = str_ireplace('https://orcid.org/', '', $orcidLink);
        }

        $data = [];
        $newItems = [];

        if ($orcidId !== false) {
            $data = $this->getOrcidDataByOrcidId($orcidId);
        } else {
            $data['errorMessage'] = 'Invalid ORCID ID! <br>Your ORCID ID should be in the format 0000-0000-0000-0000';
        }

        if (array_get($data, 'errorMessage')) {
            trace_log([
                'user_id' => $userId,
                'orcid_id' => $orcidId,
                'action' => 'ORICD RECORD IMPORT',
                $data['errorMessage'],
            ]);

            $this->localDump('Error for user: ' . $userId . ' / Orcid ID: ' . $orcidId . ' / Error: ' . $data['errorMessage']);

            OrcidLogModel::create([
                'user_id' => $userId,
                'operation' => 'import_orcid_record',
                'data' => [
                    'orcid_id' => $orcidId,
                    'status' => 'error',
                    'error_message' => $data['errorMessage'],
                ],
            ]);

            Flash::error($data['errorMessage']);
        } else {

            $expertProfile = $user->expertProfile;

            if (empty($expertProfile)) {
                $expertProfile = new ExpertModel();
                $expertProfile->user_id = $user->id;
            }

            $expertMetaData = ($expertProfile->meta_data) ? $expertProfile->meta_data : [];

            $expertMetaData['orcid'] = $orcidId;

            // save the expert profile data 
            if (empty($expertProfile->first_name) && empty($expertProfile->last_name) && !empty($data['profile'])) {
                $expertProfile->first_name = $data['profile']['first_name'];
                $expertProfile->last_name = $data['profile']['last_name'];
            }

            // save expert roles 
            if (!empty($data['roles'])) {
                $metaDataRoles = collect(array_get($expertMetaData, 'roles', []));
                foreach ($data['roles'] as $newRole) {
                    $existingRole = $metaDataRoles->where('organisation', $newRole['organisation'])
                        ->where('city', $newRole['city'])
                        ->where('country', $newRole['country'])
                        ->where('role', $newRole['role'])
                        ->first();
                    if (empty($existingRole)) {
                        $expertMetaData['roles'][] = $newRole;
                    }
                }
            }

            $expertProfile->meta_data = $expertMetaData;
            $expertProfile->save();

            // process the DOI items found in ORCID, import the ones missing from CM and then associate with the current user 
            $items = array_get($data, 'items', []);

            $returnItems = [];
            $dois = collect($items)->pluck('doi')->unique();

            $this->localDump('Found ' . count($dois) . ' DOIs for user: ' . $userId . ' / Orcid ID: ' . $orcidId);

            // get the items already in db 
            $dbItems = ItemBaseModel::with('users')
                ->whereIn('doi', $dois)
                ->get();

            foreach ($dbItems as $dbItem) {

                // force these items to be layer 1, since they behave like manual submissions by experts 
                $dbItem->layer_1 = 1;
                $dbItem->manual_submission = 1;
                $dbItem->save();

                if ($this->bulkImport) {
                    $dbItem->processAfterSave('import');
                } else {
                    $dbItem->processAfterSave();
                }

                $returnItems[$dbItem->doi] = $dbItem;

                // store the DOI in import log with the item_id associated
                $itemImportLog = new ItemImportLogModel();
                $itemImportLog->source = 'orcid_' . $orcidId;
                $itemImportLog->item_id = $dbItem->id;
                $itemImportLog->doi = $dbItem->doi;
                $itemImportLog->wos_id = $dbItem->wos_id;
                $itemImportLog->save();
            }

            $dbDois = $dbItems->pluck('doi')->unique();

            $this->localDump(count($dbDois) . ' DOIs are in local DB');

            // get the items that are not in db, but are in the API response, compare case-insensitive
            // these are the items that need to be imported from available APIs 
            $apiDois = collect(array_udiff($dois->toArray(), $dbDois->toArray(), 'strcasecmp'))->unique();

            $this->localDump(count($apiDois) . ' DOIs not found in local DB');

            foreach ($apiDois as $apiDoi) {
                $apiItem = $this->getItemDataByDoi($apiDoi, ['crossref']);

                if (!empty($apiItem)) {
                    $apiItem['layer_1'] = 1;
                    $apiItem['manual_submission'] = 1;

                    $newItem = ItemBaseModel::createItem($apiItem, 'import', 'orcid_' . $orcidId);
                    if ($newItem) {
                        $newItems[$newItem->id] = $newItem;

                        if (array_get($newItem, 'doi')) {
                            $returnItems[$newItem->doi] = $newItem;
                        }
                    }

                } else {
                    trace_log([
                        'user_id' => $userId,
                        'orcid_id' => $orcidId,
                        'doi' => $apiDoi,
                        'action' => 'ORICD RECORD IMPORT',
                        'error' => 'ORCID Import: Ddid not find DOI: ' . $apiDoi,
                    ]);

                    // store the DOI in import log with null item_id - this way we can identify the DOIs that were not found in the API
                    $itemImportLog = new ItemImportLogModel();
                    $itemImportLog->source = 'orcid_' . $orcidId;
                    $itemImportLog->doi = $apiDoi;
                    $itemImportLog->save();

                    $this->localDump('DOI not found in API:' . $apiDoi);
                }
            }

            $data['returnItems'] = $returnItems;

            if(!$this->bulkImport) {
                OrcidLogModel::create([
                    'user_id' => $userId,
                    'operation' => 'import_orcid_record',
                    'data' => [
                        'orcid_id' => $orcidId,
                        'status' => 'success',
                        'data' => $data,
                    ],
                ]);
            } else {
                // if this was executed from the console, return the new items
                return $newItems;
            }

            $this->expertsComponent->setProperty('id', $expertProfile->id);
            $this->expertsComponent->onApplyAutomaticTaxonomyOwnItems();

            Flash::success('ORCID data was imported successfully to your Expert Profile!');

            return redirect('/my-profile?tab=research');
        }
    }

    public function onTaxonomiserPreview($ids = [])
    {

        $ids = [
            '101429',
            '127536',
            '550165',
            '550295',
        ];

        $searchClass = new SearchClass;
        $items = array_get($searchClass->searchByIds($ids, 1, 1000, 'title'), 'hits.hits');

        return [
            '#orcid-modal-content-holder' => $this->renderPartial('@partials/_orcid-new-items.htm', compact('items')),
        ];
    }

    protected function validateOrcidId($orcidId)
    {
        $orcidId = str_replace(' ', '', $orcidId);
        $data = [];

        if (preg_match('#([\d]{4}-[\d]{4}-[\d]{4}-[\dx]{4})#im', $orcidId, $matches)) {
            $orcidId = $matches[1];
        } else {
            $orcidId = false;
        }
        return $orcidId;
    }

    public function getOrcidDataByOrcidId($orcidId)
    {
        $cacheKey = 'orcid-record-' . $orcidId;
        $record = null;
        $errorMessage = null;

        if (Cache::has($cacheKey)) {
            $record = Cache::get($cacheKey);
        } else {
            $requestOptions = [
                'timeout' => 60.0,
            ];
            $errorMessage = null;

            try {

                $client = new GuzzleClient($requestOptions);
                $response = $client->request('GET', 'https://pub.orcid.org/v3.0/' . $orcidId . '/record', [
                    'headers' => [
                        "Accept" => "application/json",
                        //"Authorization" => "Bearer 35951bd8-49a4-4c94-bf88-01d442fef7c7",
                    ],
                    //'debug' => true,
                ]);

                $record = json_decode($response->getBody(), true);
                Cache::put($cacheKey, $record, 1440);

            } catch (GuzzleException $ex) {
                $responseBody = (string) $ex->getResponse()->getBody(true);
                $responseBody = json_decode($responseBody, true);
                $errorMessage = $responseBody['user-message'];
            } catch (\Exception $ex) {
                $errorMessage = 'Got an error gettting the ORCID RECORD: ' . $ex->getMessage();
            }
        }

        if (!empty($record)) {
            $data['profile'] = [
                'first_name' => array_get($record, 'person.name.given-names.value'),
                'last_name' => array_get($record, 'person.name.family-name.value'),
                'biography' => array_get($record, 'person.biography'),
            ];

            $roles = [];
            $sourceRoles = array_get($record, 'activities-summary.employments.affiliation-group');

            if (!empty($sourceRoles)) {
                foreach ($sourceRoles as $sourceRole) {

                    $countryCode = array_get($sourceRole, 'summaries.0.employment-summary.organization.address.country');
                    $organisationName = trim(array_get($sourceRole, 'summaries.0.employment-summary.organization.name'));
                    if (stripos($organisationName, 'university') !== false) {
                        $type = 1;
                    } elseif (stripos($organisationName, 'institute') !== false) {
                        $type = 2;
                    } else {
                        $type = 5;
                    }

                    $role = [
                        'organisation' => $organisationName,
                        'type' => $type,
                        'city' => trim(array_get($sourceRole, 'summaries.0.employment-summary.organization.address.city')),
                        'country' => trim(Config::get('nextico.structure::countries-by-code.' . $countryCode . '.name')),
                        'role' => trim(array_get($sourceRole, 'summaries.0.employment-summary.role-title')),
                    ];
                    $roles[] = $role;
                }
            }

            $data['roles'] = $roles;

            $items = [];
            $sourceItems = array_get($record, 'activities-summary.works.group');

            if (!empty($sourceItems)) {

                foreach ($sourceItems as $sourceItem) {

                    $doi = $this->getOrcidItemDoi($sourceItem);
                    $typeName = array_get($sourceItem, 'work-summary.0.type');

                    if (strtolower($typeName) == 'journal-article') {
                        $typeName = 'Journal Article';
                    } elseif (!empty($typeName)) {
                        $typeName = 'Other';
                    }


                    if (!empty($doi)) {
                        $item = [
                            'title' => array_get($sourceItem, 'work-summary.0.title.title.value'),
                            'doi' => $doi,
                            'year' => array_get($sourceItem, 'work-summary.0.publication-date.year.value'),
                            'type_name' => $typeName,
                        ];
                        $items[$doi] = $item;
                    }

                }
            }

            $data['items'] = $items;
        }

        $data['errorMessage'] = $errorMessage;
        $data['record'] = $record;

        return $data;
    }

    protected function getItemDataByDoi($doi, $providers = ['crossref', 'db'])
    {
        $item = Cache::remember('orcid-items-doi-' . $doi, 1440, function () use ($doi, $providers) {
            $searchClass = new SearchClass;
            $item = $searchClass->getItemDataByDoi($doi, $providers);
            return $item;
        });

        return $item;
    }

    protected function getOrcidItemDoi($sourceItem)
    {
        $externalIds = collect(array_get($sourceItem, 'work-summary.0.external-ids.external-id'));
        $doiData = $externalIds->where('external-id-relationship', 'self')
            ->where('external-id-type', 'doi')->first();

        $doi = array_get($doiData, 'external-id-value');

        return $doi;
    }

    public function localDump($data) 
    {
        if($this->bulkImport) {
            dump($data);
        }
    }

}

