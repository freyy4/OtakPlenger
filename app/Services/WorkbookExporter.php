<?php

namespace App\Services;

use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class WorkbookExporter
{
    public function build(Request $r): Spreadsheet
    {
        $book = new Spreadsheet;
        $book->removeSheetByIndex(0);
        $queries = app(RecordQuery::class);
        foreach ($r->input('sheets') as $module) {
            $rows = [];
            $types = [];
            if ($module === 'summary') {
                $title = 'Ringkasan';
                $headers = ['Modul', 'Jumlah data', 'Basis tanggal'];
                foreach (config('kontenpro.modules') as $key => $def) {
                    $rows[] = [$def['label'], $queries->get($key, $r)->count(), $def['date'] === 'created_at' ? 'Tanggal dibuat (WIB)' : 'Tanggal jadwal mulai (WIB)'];
                }
            } elseif ($module === 'performance') {
                $title = 'Performa';
                $headers = ['Judul', 'Cabang', 'Platform', 'Sumber', 'Pembaruan (WIB)', 'Views', 'Likes', 'Komentar', 'Share', 'Save', 'Klik', 'Total engagement', 'Engagement rate'];
                $types = [5 => 'date', 13 => 'percent'];
                foreach ($queries->get('posts', $r)->with(['latestSnapshot', 'branch'])->cursor() as $post) {
                    $s = $post->latestSnapshot;
                    $m = Metrics::content($s);
                    $rows[] = [$post->title, $post->branch?->name, $post->platform, $s?->source, $s?->recorded_at?->timezone('Asia/Jakarta'), $s?->views, $s?->likes, $s?->comments, $s?->shares, $s?->saves, $s?->clicks, $m['engagement'], $m['engagement_rate'] === null ? null : $m['engagement_rate'] / 100];
                }
            } else {
                $def = ModuleRegistry::definition($module);
                $title = $def['label'];
                $headers = array_column($def['fields'], 'label');
                $headers[] = 'Dibuat (WIB)';
                foreach (array_values($def['fields']) as $i => $field) {
                    if (in_array($field['type'], ['money', 'datetime-local'])) {
                        $types[$i + 1] = $field['type'] === 'money' ? 'money' : 'date';
                    }
                }
                $types[count($headers)] = 'date';
                foreach ($queries->get($module, $r)->cursor() as $item) {
                    $row = [];
                    foreach ($def['fields'] as $key => $field) {
                        $value = $item->$key;
                        if ($field['type'] === 'branch') {
                            $value = $item->branch?->name;
                        } if ($field['type'] === 'post') {
                            $value = $item->post?->title;
                        } if ($field['type'] === 'datetime-local') {
                            $value = $value?->timezone('Asia/Jakarta');
                        } if ($field['type'] === 'money' && $value !== null) {
                            $value = (float) $value;
                        }
                        $row[] = $value;
                    }
                    $row[] = $item->created_at->timezone('Asia/Jakarta');
                    $rows[] = $row;
                }
            }
            $sheet = new Worksheet($book, $title);
            $book->addSheet($sheet);
            foreach (array_merge([$headers], $rows) as $i => $row) {
                foreach ($row as $j => $value) {
                    $cell = Coordinate::stringFromColumnIndex($j + 1).($i + 1);
                    if ($value instanceof \DateTimeInterface) {
                        $sheet->setCellValue($cell, Date::PHPToExcel($value));
                    } elseif (is_int($value) || is_float($value)) {
                        $sheet->setCellValue($cell, $value);
                    } else {
                        $sheet->setCellValueExplicit($cell, $value === null ? 'Belum tersedia' : (string) $value, DataType::TYPE_STRING);
                    }
                }
            }
            $last = Coordinate::stringFromColumnIndex(count($headers));
            $sheet->getStyle('A1:'.$last.'1')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
            $sheet->getStyle('A1:'.$last.'1')->getFill()->setFillType('solid')->getStartColor()->setARGB('FF156F5B');
            $sheet->freezePane('A2');
            $sheet->setAutoFilter('A1:'.$last.(count($rows) + 1));
            for ($col = 1; $col <= count($headers); $col++) {
                $letter = Coordinate::stringFromColumnIndex($col);
                $sheet->getColumnDimension($letter)->setWidth($col === 1 ? 36 : 24);
                if (isset($types[$col]) && count($rows)) {
                    $format = match ($types[$col]) {
                        'money' => '"Rp" #,##0.00','percent' => '0.00%',default => 'dd/mm/yyyy hh:mm'
                    };
                    $sheet->getStyle($letter.'2:'.$letter.(count($rows) + 1))->getNumberFormat()->setFormatCode($format);
                }
            }
        }
        $book->setActiveSheetIndex(0);

        return $book;
    }
}
