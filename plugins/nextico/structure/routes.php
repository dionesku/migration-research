<?php

use Backend\Facades\BackendAuth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Response;
use Nextico\Structure\Models\Taxonomy as TaxonomyModel;
use Nextico\Structure\Models\Expert as ExpertModel;
use Nextico\Structure\Classes\Utils;
use Maatwebsite\Excel\Facades\Excel;
use Nextico\Structure\Classes\ExpertExport;
use Nextico\Structure\Classes\ExpertCompletionExport;
use Illuminate\Support\Facades\Mail;

Route::get('taxonomy-download/{taxonomyId?}/{typeId?}', 'Nextico\Structure\Components\TaxonomiesListAdvanced@downloadTaxonomy')->name('taxonomy-download')->middleware('web');
Route::get('integration-taxonomy-download/{taxonomyId?}/{typeId?}', 'Nextico\Structure\Components\TaxonomiesListAdvanced@downloadIntegrationTaxonomy')->name('integration-taxonomy-download')->middleware('web');

Route::get('api/v1/taxonomies/{taxonomyId?}', function($taxonomyId = null) {
    if($taxonomyId) {
        $taxonomyId = intval($taxonomyId);
        $t = TaxonomyModel::find($taxonomyId);
        if(empty($t)) {
            // not found fallback
            return Response::make([
                'error' => 'Page Not Found',
            ], 404);    
        }
        
        
        $parents = [];
        foreach($t->parentsTree as $k => $v) {
            $parent = method_exists($v, 'toArray') ? $v->toArray() : $v;
            $parents[$k] = array_intersect_key($parent, array_flip(['title', 'slug', 'taxonomy_url']));
        }

        $tArray = $t->toArray();
        $tArray['parents'] = $parents;
        return $tArray;
        
    }
    else {
        return TaxonomyModel::all()->toArray();
    }
});

Route::get('api/v1/experts/{expertId?}', function($expertId = null) {
    if($expertId) {
        $expertId = intval($expertId);
        $item = ExpertModel::isExpert()
        ->local()
        ->public()
        ->with('avatar')
        ->find($expertId);

        if(empty($item)) {
            // not found fallback
            return Response::make([
                'error' => 'Page Not Found',
            ], 404);    
        }

        $data = $item->toArray();

        $data['profile_url'] = $item->profileUrl;
        $data['avatar_url'] = $item->avatarUrl;
        $data['avatar_url_square'] = $item->avatarUrlSquare;       
        unset($data['avatar']);

        $expertTaxonomyIds = $item->taxonomies->pluck('id')->toArray();
        $expertTaxonomyTree = TaxonomyModel::highlightActiveTaxonomyTreeIds($expertTaxonomyIds, true, true);
        // get rid of the separate top level groups and merge everything at first level 
        $taxonomies = array_merge(...$expertTaxonomyTree);

        $data['expertise'] = $taxonomies;

        // hide email from the public data 
        unset($data['imiscoe_email']);

        return $data;
        
    }
    
    else {

        $queryExpertIds = null;
        $query = trim(get('q', ''));
        if(!empty($query)) {

            $whereArray = []; 
            $query = Utils::cleanQueryString($query); 

            $queryArray = explode(' ', $query);
            
            foreach($queryArray as $k => $v) {
                $queryArray[$k] = '%' . trim($v) . '%';
                $whereArray[] = 'concat_ws(" ", first_name, middle_name, last_name) LIKE ?';
            }
            $queryData = DB::select('select id from nextico_structure_experts where ' . implode(' and ', $whereArray), $queryArray); 
            $queryExpertIds = (collect($queryData))->pluck('id')->toArray();
        }

        $baseQuery = ExpertModel::isExpert()
        ->local()
        ->public()
        ->with('avatar')
        ->alphabetical();

        if($queryExpertIds !== null) {
            $baseQuery->whereIn('id', $queryExpertIds);
        }
        $experts = $baseQuery->get();

        $experts = $experts->map(function($item) {

            $data = $item->toArray();

            $data['profile_url'] = $item->profileUrl;
            $data['avatar_url'] = $item->avatarUrl;
            $data['avatar_url_square'] = $item->avatarUrlSquare;       
            unset($data['avatar']);

            // hide email from the public data 
            unset($data['imiscoe_email']);

            return $data;
        });

        return $experts;
    }
});

Route::get('api/v1/experts-csv', function() {
    
    if(!BackendAuth::check()) {
        return response([
            'status' => 'error', 
            'message' => 'Not Authorised!'
        ], 403);
    }

    return Excel::download(new ExpertExport, date('Y-m-d_His') . '-migration-hub-experts.xlsx');

})->middleware('web');

Route::get('api/v1/expert-profiles-completion-xlsx', function() {
    
    if(!BackendAuth::check()) {
        return response([
            'status' => 'error', 
            'message' => 'Not Authorised!'
        ], 403);
    }

    return Excel::download(new ExpertCompletionExport, date('Y-m-d_His') . '-mighub-expert-profiles-completion.xlsx');

})->middleware('web');

Route::post('api/v1/contact-expert/{expertId?}', function($expertId = null) 
{

    $expert = null;

    if(!empty($expertId) && is_numeric($expertId) && $expertId > 0) {
        $expert = ExpertModel::whereHas('user')->find($expertId);
    }

    if(empty($expert) || empty($expert->user) || !filter_var($expert->user->email, FILTER_VALIDATE_EMAIL)) {
        return Response::make([
            'error' => 'User Not Found!',
        ], 404);    
    }

    // this expert has opted out of receiving emails 
    if(!$expert->accept_email_contact) {
        return Response::make([
            'error' => 'This user has opted out of emails!',
        ], 403);  
    }

    $data['sender_name'] = trim(post('sender_name'));
    $data['sender_email'] = trim(post('sender_email'));
    $data['email_subject'] = trim(post('email_subject'));
    $data['email_message'] = trim(post('email_message'));
    $data['receiver_email'] = $expert->user->email;
    $data['receiver_name'] = $expert->full_name;

    // validation 
    $errors = [];
    foreach($data as $k => $v) {
        if(empty($v)) {
            $errors[$k] = $k . ' cannot be empty';
        }
        elseif($k == 'sender_email' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
            $errors[$k] = $k . ' is not a valid email address';
        }
    }
    
    if(!empty($errors)) {
        return Response::make([
            'error' => 'Invalid Request Parameters!',
            'error_messages' => $errors,
        ], 400); 
    }
    
    // everything is good, send the email 
    try {
        Mail::send('nextico.structure::expert.contact', $data, function($message) use($data) {

            $message->from('noreply@crossmigration.eu', $data['sender_name']);
            $message->replyTo($data['sender_email'], $data['sender_name']);
            $message->to($data['receiver_email'], $data['receiver_name'])->bcc('dragos@nextico.ro');
            $message->subject($data['email_subject']);
        });

        return Response::make([
            'success' => 'Email Sent!',
        ], 200); 

    } catch (\Exception $ex) {
        trace_log($ex);

        return Response::make([
            'error' => 'Error sending the email!',
            'error_message' => $ex->getMessage(),
        ], 500); 
    }

    dd('END');

})->middleware('Nextico\Structure\Middleware\ApiAuthMiddleware');