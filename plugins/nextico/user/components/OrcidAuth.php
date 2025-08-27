<?php namespace Nextico\User\Components;

use Auth;
use Cms\Classes\ComponentBase;
use GuzzleHttp\Client as GuzzleClient;
use Response;
use Session;
use System\Classes\CombineAssets;

class OrcidAuth extends ComponentBase 
{

    public $user;
    public $error;
    public $showModal;

    public function componentDetails()
    {
        return [
          'name' => 'ORCID integration component',
          'description' => 'Allow users to authenticate to their ORCID account and retrieve their profile data from there'
        ];
    }

    public function init() 
    {
        parent::init();
    }
            
    public function onRun() 
    {
        parent::onRun();

        $this->user = Auth::getUser();
        
        if($this->user) {
            $jsAssets = ["~/plugins/nextico/user/assets/js/orcid-integration.js",];
            $this->addJs(CombineAssets::combine($jsAssets, base_path()));

            $orcidAuthId = $this->user->expertProfile->orcidAuthId;
            
            // the user hasn't authenticated yet with ORCID and didn't reject the ORCID modal (the value would be FALSE in that case)
            if($orcidAuthId === null) {

                // check if the user is actually returning from the authorization page on ORCID  
                // having the code param set 
                $authCode = get('code'); 

                if(preg_match('#^[a-z0-9]{6}$#i', $authCode)) {

                    // if we have a valid authorization code, try to obtain an ORCID Auth Token from it 
                    $orcidAuthData = $this->getAuthData($authCode);

                    if(!empty($orcidAuthData)) {
                        $this->user->expertProfile->orcidAuthData = $orcidAuthData;
                        $this->user->expertProfile->orcidRecord = $this->getUserRecord($this->user->expertProfile->orcidAuthToken, $this->user->expertProfile->orcidAuthId);

                        $this->user->expertProfile->save();
                    }
                    else {
                        $this->showModal = true;
                    }
                }
                else {
                    $this->showModal = true;
                    //$this->getUserRecord($accessToken, $orcidId);
                }
            }   
            
            $this->showModal = true;
        }
    }

    /**
     * Authenticate the user with ORCID and get back the auth data, including orcid id and access token 
     * 
     * @param string $authCode the auth code returned by the authorize process 
     * 
     * @return array the auth data array returned by ORCID API 
     */
    private function getAuthData($authCode) 
    {

        $requestOptions = [
            'timeout'  => 60.0,
        ];

        $client = new GuzzleClient($requestOptions);

        try {
            
            $response = $client->request('POST', 'https://sandbox.orcid.org/oauth/token', [
                'headers' => [
                    "Accept" => "application/json",
                ],
                'form_params' => [
                    'client_id' => 'APP-WAJULTQL6XN8Q13R', 
                    'client_secret' => '8a688442-bc3c-4dfd-82cb-fa08d37c6df0', 
                    'grant_type' => 'authorization_code', 
                    'code' => $authCode, 
                ]
                //'debug' => true,
            ]);
    
            return json_decode($response->getBody(), true);
        }
        catch(\Exception $ex) {

            $error = 'User ' . $this->user->id . ' got an error on ORCID Authentication: ' . $ex->getMessage();
            //$this->error = $error;
            dump($error); 
            trace_log($error);
        }
    }

    /**
     * Use the access token and ORCID iD to retrieve user record from ORCID API 
     * 
     * @param string $accessToken the access token obtained from ORCID API after the authorization process
     * @param string $orcidId the orcid id obtained from ORCID API after the authorization process 
     * 
     * @return array user record data from ORCID 
     */
    private function getUserRecord($accessToken, $orcidId) 
    {
        $requestOptions = [
            'timeout'  => 60.0,
        ];

        $client = new GuzzleClient($requestOptions);

        try {
            $response = $client->request('GET', 'https://api.sandbox.orcid.org/v2.1/'. $orcidId . '/record', [
                'headers' => [
                    //"Accept" => "application/vnd.orcid+xml",
                    "Accept" => "application/json",
                    "Authorization" => "Bearer " . $accessToken
                ],
                //'debug' => true,
            ]);
    
            return json_decode($response->getBody(), true);
        }
        catch(\Exception $ex) {

            $error = 'User ' . $this->user->id . ' got an error gettting the ORCID RECORD: ' . $ex->getMessage();
            //$this->error = $error;
            dump($error); 
            trace_log($error);
        }
    }

}

