<?php namespace Nextico\Structure\Classes;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
// use Nextico\Structure\Models\Taxonomy as TaxonomyModel;
// use Nextico\Structure\Models\IntegrationTaxonomy as IntegrationTaxonomyModel;
use Nextico\Structure\Models\TaxonomyConfig as TaxonomyConfigModel;

class TaxonomyExport implements FromView, ShouldAutoSize, WithEvents
{

    protected $modelClass = 'Nextico\\Structure\\Models\\Taxonomy';
    protected $taxonomyId;
    protected $typeId;
    protected $data;

    public function __construct(int $taxonomyId = null, int $typeId = null, array $data = [])
    {
        $this->taxonomyId = $taxonomyId;
        $this->typeId = $typeId;
        $this->data = $data;

        if (isset($data['modelClass']) && ($data['modelClass'] === true || stripos($data['modelClass'], 'IntegrationTaxonomy') !== false))
        {
            $this->modelClass = 'Nextico\\Structure\\Models\\IntegrationTaxonomy';
        }
    }

    public function view(): View
    {
        // $tree = TaxonomyModel::getTaxonomyTree(true); 
        $tree = $this->modelClass::getTaxonomyTree(true);
        foreach($tree as $k => $v) {
            $tree[$k] = $v->toArray();
        }
        
        if($this->typeId && isset($tree[$this->typeId])) {
            $tree = [$this->typeId => $tree[$this->typeId]];
        }
        elseif($this->taxonomyId) {

            // $taxonomyModel = TaxonomyModel::find($this->taxonomyId);
            $taxonomyModel = $this->modelClass::find($this->taxonomyId);

            if(!empty($taxonomyModel)) {
                $itemTree = $this->getTaxonomyParentsRecursiveTopBottom($taxonomyModel->toArray(), $this->taxonomyId);
                $typeId = $itemTree['type'];

                $tree = [
                    $typeId => [
                        $itemTree,
                    ],
                ];

            }
            
        } 

        $configs = TaxonomyConfigModel::where('config_live', 1)->get()->pluck('advanced_search_query', 'taxonomy_id');

        return view('nextico.structure::topics', [
            'tree' => $tree, 
            'configs' => $configs, 
            'data' => $this->data,
        ]);
    }

    /**
     * Crawl the taxonomy up and generate a tree from bottom to top
     */
    public function getTaxonomyParentsRecursiveBottomTop($item, $data = []) 
    {
        // if the item has parents, get them
        if($item['parent_id']) { 
            // $parent = TaxonomyModel::find($item['parent_id'])->toArray();
            $parent = $this->modelClass::find($item['parent_id'])->toArray();
            $item['parent'] = $this->getTaxonomyParentsRecursiveBottomTop($parent, $data);
        }
        return $item;
    }

    /**
     * Crawl the taxonomy up and generate a tree from top to bottom
     */
    public function getTaxonomyParentsRecursiveTopBottom($item, $taxonomyId = null) 
    {

        if($taxonomyId == $item['id']) {
            // $item = TaxonomyModel::getTaxonomyWithNestedChildren($item, 'title_stripped', 'asc');
            $item = $this->modelClass::getTaxonomyWithNestedChildren($item, 'title_stripped', 'asc');
        }

        // if the item has parents, get them
        if($item['parent_id']) { 
            // $parent = TaxonomyModel::find($item['parent_id'])->toArray();
            $parent = $this->modelClass::find($item['parent_id'])->toArray();
            if(!isset($parent['title_stripped'])) {
                $parent['title_stripped'] = $parent['title'];
            }
            $parent['children'] = [
                $item,
            ];

            return $this->getTaxonomyParentsRecursiveTopBottom($parent);
        }
        return $item;
    }


    /**
     * calculates intersection of two arrays like array_intersect_key but recursive
     *
     * @param  array/mixed  master array
     * @param  array        array that has the keys which should be kept in the master array
     * @return array/mixed  cleand master array
     */
    protected function arrayIntersectRecursive($master, $mask) 
    {
        if (!is_array($master)) { return $master; }
        foreach ($master as $k=>$v) {
            if (!isset($mask[$k])) { unset ($master[$k]); continue; } // remove value from $master if the key is not present in $mask
            if (is_array($mask[$k])) { $master[$k] = $this->arrayIntersectRecursive($master[$k], $mask[$k]); } // recurse when mask is an array
            // else simply keep value
        }
        return $master;
    }

    /**
     * Use this to apply formatting 
     * @return array
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class    => function(AfterSheet $event) {

                                
                $cellRange = 'A1:W1'; // All headers

                $styleArray = [
                    'font' => [
                        'bold' => true,
                        'size' => 14,
                        'color' => [
                            'rgb' => '000000',
                        ],
                    ],
                    'alignment' => [
                        'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT,
                    ],
                    'borders' => [
                        'bottom' => [
                            'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                        ],
                    ],
                    'fill' => [
                        'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                        'startColor' => [
                            'argb' => 'F6F6F6',
                        ],
                    ],
                ];
                
                $event->sheet->getDelegate()->getStyle($cellRange)->applyFromArray($styleArray);

                
            },
        ];
    }

}