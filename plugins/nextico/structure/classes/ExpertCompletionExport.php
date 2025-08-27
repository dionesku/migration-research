<?php

namespace Nextico\Structure\Classes;

use Maatwebsite\Excel\Concerns\FromCollection;
use Nextico\Structure\Models\Expert as ExpertModel;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ExpertCompletionExport implements FromCollection, WithHeadings
{

    public function collection()
    {
        ini_set('memory_limit', '1G');
        $query = ExpertModel::with('taxonomies')
            ->with('user')
            ->with('items')
            // ->has('taxonomies', '=', 0)
            // ->limit(50)
            // ->count()
        ;

        $expertsData = [];
        $query->chunk(100, function ($experts) use (&$expertsData) {
            
            foreach ($experts as $itemRaw) {
                $expertsData[] = [
                    'id' => $itemRaw->id,
                    'user id' => $itemRaw->user ? $itemRaw->user->id : '',
                    'name' => $itemRaw->full_name,
                    'email' => $itemRaw->user ? $itemRaw->user->email : '',
                    'imiscoe email' => $itemRaw->imiscoe_email,
                    'profile_url' => $itemRaw->profileUrl,
                    'public' => $itemRaw->public,
                    'user account active' => $itemRaw->user ? intval($itemRaw->user->is_activated) : '',
                    'biography' => intval(strlen(trim(strip_tags($itemRaw->biography))) > 0),
                    // 'biography value' => $itemRaw->biography, 
                    'external url' => intval(strlen(trim($itemRaw->url)) > 0),
                    // 'url value' => $itemRaw->url, 
                    'orcid' => intval(strlen(trim(array_get($itemRaw->meta_data, 'orcid', ''))) > 0),
                    'linkedin' => intval(strlen(trim(array_get($itemRaw->meta_data, 'linkedin', ''))) > 0),
                    'twitter' => intval(strlen(trim(array_get($itemRaw->meta_data, 'twitter', ''))) > 0),
                    'researcher_id' => intval(strlen(trim(array_get($itemRaw->meta_data, 'researcher_id', ''))) > 0),
                    'research_gate' => intval(strlen(trim(array_get($itemRaw->meta_data, 'research_gate', ''))) > 0),
                    // 'linkedin value' => trim(array_get($itemRaw->meta_data, 'linkedin', '')),
                    'expertise' => intval(count($itemRaw->taxonomies) > 0),
                    'roles' => intval(count(array_get($itemRaw->meta_data, 'roles', [])) > 0),
                    'research' => intval(count($itemRaw->items) > 0),
                ];
            }
        });


        // $expertsData = $experts->map(function ($itemRaw) {
        //     $item = [
        //         'id' => $itemRaw->id,
        //         'user id' => $itemRaw->user ? $itemRaw->user->id : '',
        //         'name' => $itemRaw->full_name,
        //         'email' => $itemRaw->user ? $itemRaw->user->email : '',
        //         'imiscoe email' => $itemRaw->imiscoe_email,
        //         'profile_url' => $itemRaw->profileUrl,
        //         'public' => $itemRaw->public,
        //         'user account active' => $itemRaw->user ? intval($itemRaw->user->is_activated) : '',
        //         'biography' => intval(strlen(trim(strip_tags($itemRaw->biography))) > 0),
        //         // 'biography value' => $itemRaw->biography, 
        //         'external url' => intval(strlen(trim($itemRaw->url)) > 0),
        //         // 'url value' => $itemRaw->url, 
        //         'orcid' => intval(strlen(trim(array_get($itemRaw->meta_data, 'orcid', ''))) > 0),
        //         'linkedin' => intval(strlen(trim(array_get($itemRaw->meta_data, 'linkedin', ''))) > 0),
        //         'twitter' => intval(strlen(trim(array_get($itemRaw->meta_data, 'twitter', ''))) > 0),
        //         'researcher_id' => intval(strlen(trim(array_get($itemRaw->meta_data, 'researcher_id', ''))) > 0),
        //         'research_gate' => intval(strlen(trim(array_get($itemRaw->meta_data, 'research_gate', ''))) > 0),
        //         // 'linkedin value' => trim(array_get($itemRaw->meta_data, 'linkedin', '')),
        //         'expertise' => intval(count($itemRaw->taxonomies) > 0),
        //         'roles' => intval(count(array_get($itemRaw->meta_data, 'roles', [])) > 0),
        //         'research' => intval(count($itemRaw->items) > 0),
        //     ];
        //     return $item;
        // });

        // dd($expertsData); 

        return collect($expertsData);
    }

    public function headings(): array
    {
        return [
            "ID",
            "User ID",
            "Name",
            "Email",
            "Imiscoe Email",
            "Mighub URL",
            "Published",
            "User Account Active",
            "Biography",
            "External URL",
            "ORCID",
            "LinkedIn",
            "Twitter",
            "Researcher ID",
            "Research Gate",
            "Expertise",
            "Roles",
            "Research Items",
        ];
    }
}
