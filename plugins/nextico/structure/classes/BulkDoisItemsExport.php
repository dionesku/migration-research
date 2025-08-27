<?php namespace Nextico\Structure\Classes;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Hyperlink;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class BulkDoisItemsExport implements FromArray, WithHeadings, ShouldAutoSize, WithEvents
{

    protected $itemsData;

    public function __construct(array $itemsData)
    {
        $this->itemsData = $itemsData;
    }

    /**
     * Convert the url field to actual link 
     * @return array
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class    => function(AfterSheet $event) {
                /** @var Worksheet $sheet */
                foreach ($event->sheet->getColumnIterator('E', 'E') as $row) {
                    foreach ($row->getCellIterator() as $cell) {
                        if (str_contains($cell->getValue(), '://')) {
                            $cell->setHyperlink(new Hyperlink($cell->getValue(), 'Read'));

                             // Upd: Link styling added
                             $event->sheet->getStyle($cell->getCoordinate())->applyFromArray([
                                'font' => [
                                    'color' => ['rgb' => '0000FF'],
                                    'underline' => 'single'
                                ]
                            ]);
                        }
                    }
                }
            },
        ];
    }

    public function array(): array
    {
        return $this->itemsData;
    }

    public function headings(): array
    {
        return ["Crt", "DOI", "Item ID", "Is new item", "Item URL"];
    }

}