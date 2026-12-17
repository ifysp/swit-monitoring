<?php

namespace App\Support;

// File: app/Support/ExcelExport.php  (FILE BARU — di app/Support, sama dengan Rupiah.php)
// Membuat file Excel (.xlsx) langsung diunduh. Memakai OpenSpout yang sudah terpasang bersama Filament
// (tidak perlu package tambahan, tidak perlu queue).

use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExcelExport
{
    /**
     * @param  string  $filename  tanpa .xlsx, contoh "invoice-2026"
     * @param  array<int, string>  $headings  judul kolom
     * @param  iterable<array<int, mixed>>  $rows  isi baris (urutan sama dengan judul)
     * @param  string|null  $title  judul di baris paling atas (opsional)
     */
    public static function download(string $filename, array $headings, iterable $rows, ?string $title = null): StreamedResponse
    {
        $filename = str($filename)->slug() . '-' . now()->format('Ymd-His') . '.xlsx';

        return response()->streamDownload(function () use ($headings, $rows, $title) {
            $options = new Options;
            // lebar kolom: 22 karakter, kolom pertama 28
            $options->setColumnWidth(28, 1);
            if (count($headings) > 1) {
                $options->setColumnWidth(22, ...range(2, count($headings)));
            }

            $writer = new Writer($options);
            $writer->openToFile('php://output');

            if ($title) {
                $writer->addRow(Row::fromValues([$title], (new Style)->setFontBold()->setFontSize(13)));
                $writer->addRow(Row::fromValues(['Diunduh ' . now()->format('d/m/Y H:i')]));
                $writer->addRow(Row::fromValues([]));
            }

            $writer->addRow(Row::fromValues(
                $headings,
                (new Style)->setFontBold()->setFontColor('FFFFFF')->setBackgroundColor('0F766E'),
            ));

            foreach ($rows as $row) {
                $writer->addRow(Row::fromValues(array_map(fn ($value) => static::cell($value), array_values($row))));
            }

            $writer->close();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /** Sesuaikan nilai agar bisa ditulis ke sel Excel. */
    protected static function cell(mixed $value): bool|float|int|string|null
    {
        return match (true) {
            $value === null => null,
            $value instanceof \BackedEnum && method_exists($value, 'getLabel') => $value->getLabel(),
            $value instanceof \BackedEnum => $value->value,
            $value instanceof \DateTimeInterface => $value->format('d/m/Y'),
            is_bool($value), is_int($value), is_float($value) => $value,
            default => (string) $value,
        };
    }
}