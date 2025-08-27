<?php
namespace Nextico\User\Classes;

use Nextico\Structure\Models\Expert as ExpertModel;
use RainLab\User\Models\User as UserModel;
use DB;
class UserApi
{
    public function imiscoeUsers()
    {

        $profiles = ExpertModel::where('imiscoe_id', '>', 0)->with('user')->whereHas('user', function ($query) {
            $query->whereNotNull('reset_password_code')
                ->where('reset_password_code', '<>', '')
                ->where('is_activated', '<>', 1);
        })
            //->limit(5)
            ->get();

        $data = [];

        foreach ($profiles as $profile) {
            $data[] = [
                'imiscoe_id' => $profile->imiscoe_id,
                'imiscoe_email' => $profile->imiscoe_email,
                'first_name' => $profile->first_name,
                'last_name' => $profile->last_name,
                'activation_url' => url('confirm-account') . '?reset=' . $profile->user->id . '!' . $profile->user->reset_password_code,
            ];
        }

        return response()->json($data, 200, [], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }

    /**
     * Inactive user accounts 
     */
    public function inactiveUsers($format = 'json')
    {
        $format = strtolower(($format));

        if (!in_array($format, ['json', 'csv'])) {
            $format = 'json';
        }

        $users = UserModel::select('id', 'name', 'email', 'is_activated')
            ->where('is_activated', '<>', 1)
            ->get();


        if ($format == 'csv') {
            $result = $this->buildCsvContent($users->toArray(), ['ID', 'Name', 'Email', 'Is Active']);
            return $this->returnCsv($result, 'migration-research-inactive-users');
        } else {
            return response()->json($users, 200, [], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        }

    }

    /**
     * List of active users who haven't published theirs profiles 
     */
    public function activeUsersNoPublishedProfiles($format = 'json')
    {
        $format = strtolower(($format));

        if (!in_array($format, ['json', 'csv'])) {
            $format = 'json';
        }

        $users = UserModel::select('id', 'name', 'email')
            //->with('expertProfile')
            ->whereHas('expertProfile', function ($query) {
                $query->where('public', 0);
            })->get();

        if ($format == 'csv') {
            $result = $this->buildCsvContent($users->toArray(), ['ID', 'Name', 'Email']);
            return $this->returnCsv($result, 'migration-research-active-users-not-published');
        } else {
            return response()->json($users, 200, [], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        }

    }

    /**
     * List of active users who haven't published theirs profiles 
     */
    public function allExpertProfiles($format = 'json')
    {

        ini_set('memory_limit', '1024M');

        $format = strtolower(($format));

        if (!in_array($format, ['json', 'csv'])) {
            $format = 'json';
        }

        $profiles = DB::table('nextico_structure_experts as nse')
            ->join('users', 'nse.user_id', '=', 'users.id')
            ->leftJoin(DB::raw('(SELECT expert_id FROM nextico_structure_expert_taxonomy GROUP BY expert_id) as expert_taxonomy'), 'nse.id', '=', 'expert_taxonomy.expert_id')
            ->select(
                'nse.id', 
                'nse.first_name',
                'nse.last_name',
                'nse.city',
                'nse.country',
                'nse.biography',
                'nse.meta_data',
                'nse.public',
                'nse.created_at',
                'nse.updated_at',
                DB::raw('IF(expert_taxonomy.expert_id IS NULL, "No", "Yes") as expertise')
            )
            ->get();

        $profilesExport = [];

        $profiles->each(function ($profile) use (&$profilesExport) {

            $profileMetaData = json_decode($profile->meta_data);

            $profilesExport[] = [
                'id' => $profile->id,
                'first_name' => $profile->first_name,
                'last_name' => $profile->last_name,
                'city' => $profile->city,
                'country' => $profile->country,
                'bio' => strip_tags($profile->biography),
                'public' => $profile->public,
                'profile_link' => url('/experts/' . str_slug($profile->first_name . ' ' . $profile->last_name) . '/' . $profile->id),
                'expertise' => $profile->expertise, 
                'orcid' => $profileMetaData->orcid ?? '',
                'researcher_id' => $profileMetaData->researcher_id ?? '',
                'research_gate' => $profileMetaData->research_gate ?? '',
                'linkedin' => $profileMetaData->linkedin ?? '',
                'twitter' => $profileMetaData->twitter ?? '',
                'created_at' => $profile->created_at,
                'updated_at' => $profile->updated_at,
            ];
        });

        if ($format == 'csv') {
            $result = $this->buildCsvContent($profilesExport, ['ID', 'First Name', 'Last Name', 'City', 'Country', 'Bio', 'Public', 'Profile Link', 'Expertise', 'ORCID', 'Researcher ID', 'Research Gate', 'LinkedIn', 'Twitter', 'Created At', 'Updated At']);
            return $this->returnCsv($result, 'migration-research-all-expert-profiles');
        } else {
            return response()->json($profilesExport, 200, [], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        }

    }

    protected function returnCsv($result, $fileName = 'data-export', $addTimestamp = true)
    {
        $fileName = ($addTimestamp ? $fileName . '-' . date('Ymd-His') : $fileName) . '.csv';

        return response($result, 200, [
            'Cache-Control' => 'must-revalidate',
            'Pragma' => 'must-revalidate',
            'Content-type' => 'application/vnd.ms-excel',
            'Content-disposition' => 'attachment; filename=' . $fileName,
        ]);
    }

    protected function buildCsvContent($data, $columns = [])
    {
        // output up to 20MB is kept in memory, if it becomes bigger it will automatically be written to a temporary file
        $csv = fopen('php://temp/maxmemory:'. (20*1024*1024), 'r+');

        fputcsv($csv, $columns);

        foreach($data as $row) {
            fputcsv($csv, array_values($row));
        }
        rewind($csv);

        // put it all in a variable
        $output = stream_get_contents($csv);

        return $output;
    }
}