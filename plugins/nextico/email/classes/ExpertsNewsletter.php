<?php

namespace Nextico\Email\Classes;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\View;
use Nextico\Structure\Models\Expert;
use Nextico\Structure\Models\ItemBase;
use Nextico\Email\Classes\MailgunApi;

class ExpertsNewsletter
{

    public function __construct()
    {
        $this->apiBaseUrl = Config::get('nextico.email::mailgunApi.apiBaseUrl');
        $this->apiKey = Config::get('nextico.email::mailgunApi.apiKey');
        $this->domain = Config::get('nextico.email::mailgunApi.domain');
    }

    public function sendExpertsEmail()
    {
        $experts = $this->getExpertsToMail();

        $mailgunApi = new MailgunApi();

        foreach($experts as $expert) {
            if(count($expert['items']) == 0) {
                continue;
            }
            $mailgunApi->sendEmail('dionesku@gmail.com', $expert['html']);
            $mailgunApi->sendEmail('bogdan@youngminds.ro', $expert['html']);
        }
    }

    public function getExpertsToMail()
    {
        $experts = Expert::with('user')
            ->with('taxonomies')
            // ->select('id', 'email', 'first_name')
            ->has('taxonomies', '>', 0)
            ->skip(1000)
            ->limit(2)
            ->get();

        $data = [];

        foreach ($experts as $expert) {

            // get the expert taxonomies
            $expertTaxonomies = $expert->taxonomies->pluck('id')->toArray();

            // get the items for this expert's taxonomies
            $taxonomyStructureItems = ItemBase::whereHas('taxonomies', function ($q) use ($expertTaxonomies) {
                $q->whereIn('taxonomy_id', $expertTaxonomies);
            })
                ->select('id', 'title', 'abstract')
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get()
                ->map(function ($item) {
                    return [
                        'title' => $item->title,
                        'abstract' => $item->abstract,
                        'id' => $item->id,
                        'url' => url('item', [
                            'slug' => str_slug(strip_tags($item->title)),
                            'id' => $item->id
                        ]),
                    ];
                });

            $expert->structureItems = $taxonomyStructureItems;
            $firstName = $expert->first_name;

            $data[] = [
                'email' => $expert->user['email'],
                'first_name' => $expert->first_name,
                'last_name' => $expert->last_name,
                // 'taxonomies' => $expert->taxonomies->pluck('id')->toArray(),
                'items' => $taxonomyStructureItems,
                'html' => View::make('nextico.email::newsletter', compact('taxonomyStructureItems', 'firstName'))->render(),
            ];
        }

        return $data;
    }

}