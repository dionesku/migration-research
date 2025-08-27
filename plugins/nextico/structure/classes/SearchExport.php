<?php namespace Nextico\Structure\Classes;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;

class SearchExport implements FromView, ShouldAutoSize, WithEvents
{

    protected $data;
    protected $viewType;

    public function __construct(array $data = [], string $viewType = 'search-stats')
    {
        $this->data = $data;
        $this->viewType = $viewType;
    }

    public function view(): View
    {   
        return view('nextico.structure::search-stats', $this->data);
    }

    /**
     * Use this to apply formatting 
     * @return array
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class    => function(AfterSheet $event) {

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
                $event->sheet->getDelegate()->getStyle('A1:W1')->applyFromArray($styleArray);
                $event->sheet->getDelegate()->getStyle('A11:W11')->applyFromArray($styleArray);


                $cellRange = 'A2:B100'; // first 10000 rows of content
                $styleArray = [
                    'font' => [
                        'size' => 12,
                    ],
                    'alignment' => [
                        'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT,
                        'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_TOP,
                        'wrapText' => true, 
                    ],
                ];
                $event->sheet->getDelegate()->getStyle('A2:B9')->applyFromArray($styleArray);
                $event->sheet->getDelegate()->getStyle('A12:B1000')->applyFromArray($styleArray);

                // move the cursor to first cell
                $event->sheet->getDelegate()->getStyle('A1');

                
            },
        ];
    }

}