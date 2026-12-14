<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RekapExport implements FromArray, ShouldAutoSize, WithHeadings, WithStyles
{
    public function __construct(private array $kolom, private array $baris) {}

    public function array(): array
    {
        return $this->baris;
    }

    public function headings(): array
    {
        return $this->kolom;
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}
