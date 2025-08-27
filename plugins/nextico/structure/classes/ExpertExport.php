<?php namespace Nextico\Structure\Classes;

use Maatwebsite\Excel\Concerns\FromCollection;
use Nextico\Structure\Models\Expert as ExpertModel;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ExpertExport implements FromCollection, WithHeadings
{

    public function collection()
    {
        $experts = ExpertModel::with('user')
            ->local()
            // ->limit(10)
            ->get();

        $experts = $experts->map(function($item) {
            $expert = [];
            $expert['id'] = $item->id;
            $expert['email'] = $item->user->email;
            $expert['active'] = $item->user->is_activated;
            $expert['expert'] = $item->expert;
            $expert['first_name'] = $item->first_name;
            $expert['last_name'] = $item->last_name;
            $expert['full_name'] = $item->full_name;

            return $expert;
        });

        return $experts;
    }

    public function headings(): array
    {
        return ["ID", "Email", "Active", "First Name", "Last Name", "Full Name"];
    }

}