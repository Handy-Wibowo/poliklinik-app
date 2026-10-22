<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Dasar export Excel (.xlsx) memakai PhpSpreadsheet langsung.
 *
 * Setiap turunan hanya perlu menyediakan judul, header kolom, dan baris data.
 * Berkas dikirim sebagai stream supaya tidak perlu menyimpan file sementara.
 */
abstract class SpreadsheetExport
{
    /** Judul sheet sekaligus nama berkas (tanpa ekstensi). */
    abstract public function title(): string;

    /** @return array<int, string> */
    abstract public function headings(): array;

    /** @return array<int, array<int, mixed>> */
    abstract public function rows(): array;

    public function filename(): string
    {
        return $this->title().'-'.now()->format('Ymd-His').'.xlsx';
    }

    public function download(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(substr($this->title(), 0, 31));

        $headings = $this->headings();
        $rows = $this->rows();

        // Header
        $sheet->fromArray($headings, null, 'A1');

        $lastColumn = $this->columnLetter(count($headings));
        $sheet->getStyle('A1:'.$lastColumn.'1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '2D4499'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(22);

        // Data
        $rowNumber = 2;
        foreach ($rows as $row) {
            $sheet->fromArray(array_values($row), null, 'A'.$rowNumber);
            $rowNumber++;
        }

        $lastRow = max(1, $rowNumber - 1);

        if ($lastRow >= 2) {
            $sheet->getStyle('A1:'.$lastColumn.$lastRow)->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'D1D5DB'],
                    ],
                ],
            ]);
        }

        // Lebar kolom menyesuaikan isi
        foreach (range(1, count($headings)) as $index) {
            $letter = $this->columnLetter($index);
            $sheet->getColumnDimension($letter)->setAutoSize(true);
        }

        $sheet->freezePane('A2');

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $this->filename(), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    private function columnLetter(int $index): string
    {
        return \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($index);
    }
}
