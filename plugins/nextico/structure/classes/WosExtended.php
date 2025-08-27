<?php namespace Nextico\Structure\Classes;

use Cache;
use Illuminate\Support\Facades\Config;
use October\Rain\Exception\ApplicationException;

class WosExtended 
{

    protected $apiConfig;

    public function __construct($apiId = 6) 
    {
        $apiConfig = Config::get('nextico.crawler::apis.' . $apiId);

        if (empty($apiConfig)) {
            throw new ApplicationException('Wrong API ID');
        }
        $this->apiConfig = $apiConfig;
    }

    public function search($params = []) 
    {
        dd($params); 
    }

    public function updateWosCitationsCount($sid = null) 
    {

        return false;

        if($sid) {

            $soapClient = new \SoapClient('http://search.webofknowledge.com/esti/wokmws/ws/WokSearch?wsdl');
            $soapClient->__setCookie('SID', $sid);
            // $functions = $soapClient->__getFunctions();

            $response = $soapClient->search([
                'queryParameters' => [
                    'databaseId' => 'WOS', 
                    'userQuery' => 'IS=0167-5923',
                    'queryLanguage' => 'en',
                ],
                'retrieveParameters' => [
                    'firstRecord' => 1, 
                    'count' => 2, 
                    'viewField' => [
                        'collectionName' => 'WOS', 
                        'fieldName' => 'identifier',
                    ],
                    'option' => [
                        'key' => 'RecordIDs',
                        'value' => 'On',
                    ],
                ],
            ]);

        }
        else {
            dd('No SID session id found! Please authenticate!');
        }

        dd($response);
        
        
    }

}