<?php
namespace Nextico\Email\Classes;


use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\View;

class MailgunApi
{

    public $apiBaseUrl = '';
    public $apiKey = '';
    public $domain = '';

    public function __construct()
    {
        $this->apiBaseUrl = Config::get('nextico.email::mailgunApi.apiBaseUrl');
        $this->apiKey = Config::get('nextico.email::mailgunApi.apiKey');
        $this->domain = Config::get('nextico.email::mailgunApi.domain');
    }
    public function sendEmail($to, $html)
    {
        $mailgunApiBaseUrl = $this->apiBaseUrl;
        $mailgunApiKey = $this->apiKey;
        $mailgunSendDomanin = $this->domain;

        $client = new Client();


        // try {
        //     $response = $client->request('POST', "{$mailgunApiBaseUrl}/{$mailgunSendDomanin}/messages", [
        //         'auth' => ['api', $mailgunApiKey],
        //         'multipart' => [
        //             [
        //                 'name' => 'from',
        //                 'contents' => 'Expert User 4 <postmaster@' . $mailgunSendDomanin . '>'
        //             ],
        //             [
        //                 'name' => 'to',
        //                 'contents' => 'dionesku@gmail.com'
        //             ],
        //             [
        //                 'name' => 'subject',
        //                 'contents' => 'Mailgun is awesome'
        //             ],
        //             [
        //                 'name' => 'html',
        //                 'contents' => $htmlContent,
        //             ],
        //             [
        //                 'name' => 'recipient-variables',
        //                 'contents' => json_encode([
        //                     'dionesku@gmail.com' => [
        //                         'fname' => 'Bob',
        //                         'lname' => 'Mailgun',
        //                         'gift' => 'high five'
        //                     ],
        //                     'dragos@cukibo.com' => [
        //                         'fname' => 'Foo',
        //                         'lname' => 'Bar',
        //                         'gift' => 'fist bump'
        //                     ],
        //                 ])
        //             ],
        //         ],
        //     ]);

        //     echo "Mailgun Response: " . $response->getStatusCode() . "\n";
        //     echo $response->getBody();

        // } catch (GuzzleException $e) {
        //     echo "Error sending email: " . $e->getMessage();
        // }

        try {
            $response = $client->request('POST', "{$mailgunApiBaseUrl}/{$mailgunSendDomanin}/messages", [
                'auth' => ['api', $mailgunApiKey],
                'multipart' => [
                    [
                        'name' => 'from',
                        'contents' => 'MigrationResearch <postmaster@' . $mailgunSendDomanin . '>'
                    ],
                    [
                        'name' => 'to',
                        'contents' => $to, 
                    ],
                    [
                        'name' => 'subject',
                        'contents' => 'Migration Research Newsletter [' . date('Y-m-d') . ']',
                    ],
                    [
                        'name' => 'html',
                        'contents' => $html,
                    ],
                ],
            ]);

            echo "Mailgun Response: " . $response->getStatusCode() . "\n";
            echo $response->getBody();


        } catch (GuzzleException $e) {
            echo "Error sending email: " . $e->getMessage();
        }

        // try {
        //     $response = $client->request('POST', "https://api.eu.mailgun.net/v3/$mailgunSendDomanin/messages", [
        //         'auth' => ['api', $mailgunApiKey],
        //         'form_params' => [
        //             'from' => 'Migration Research <postmaster@' . $mailgunSendDomanin . '>',
        //             'to' => $to,
        //             'subject' => $subject,
        //             'text' => $text,
        //             'html' => $html,
        //             'o:tracking-opens' => 'yes'
        //         ]
        //     ]);

        //     dd($response->getBody()->getContents());   
        // } catch (\Throwable $th) {
        //     dd('Error', $th->getMessage());
        // }
    }
}