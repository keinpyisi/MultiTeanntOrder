<?php

declare(strict_types=1);

require __DIR__.'/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;

$path = $argv[1] ?? null;
if (! $path || ! is_string($path)) {
    fwrite(STDERR, "Usage: php src/scripts/inspect_budget_excel.php <path-to-xlsx>\n");
    exit(2);
}
if (! file_exists($path)) {
    fwrite(STDERR, "File not found: {$path}\n");
    exit(2);
}

$reader = IOFactory::createReaderForFile($path);
$reader->setReadDataOnly(true);
$spreadsheet = $reader->load($path);
$sheet = $spreadsheet->getSheet(0);

$highestRow = min(50, $sheet->getHighestRow());
$highestCol = min(30, Coordinate::columnIndexFromString($sheet->getHighestColumn()));

for ($r = 1; $r <= $highestRow; $r++) {
    $vals = [];
    for ($c = 1; $c <= $highestCol; $c++) {
        $addr = Coordinate::stringFromColumnIndex($c).$r;
        $v = $sheet->getCell($addr)->getValue();
        if (is_object($v)) {
            $v = (string) $v;
        }
        $vals[] = trim((string) $v);
    }
    if (trim(implode('', $vals)) !== '') {
        echo $r."\t".json_encode($vals, JSON_UNESCAPED_UNICODE).PHP_EOL;
    }
}

$spreadsheet->disconnectWorksheets();
unset($spreadsheet);
