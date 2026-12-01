<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

/**
 * The FCS results sheet in the exams officer's layout: for each station, each examiner's name and marks by case and
 * question; then the totals, %, Grade (% / 10) and Pass / Fail, worked out by formulas in the sheet.
 *
 * $data is the report of cosecsa-api App\Services\FcsReport. As there, a station is the marks entered added up out of two
 * examiners' maximum (more when more marked), the default from 2026, or, under "average", the average of its examiners,
 * worth two examiners' marks (with two examiners: the plain sum). Each station's counted points and maximum are kept in
 * hidden columns at the right, which the totals add up.
 *
 * A second sheet, "Best Overall", lists the candidates of every FCS specialty by % marks, to find the best overall one.
 */
class FcsResultsWorkbook
{
    /** $overall: the rows of cosecsa-api exam-results/report/overall (null leaves the "Best Overall" sheet out). */
    public static function make(array $data, ?array $overall = null): Spreadsheet
    {
        $book = new Spreadsheet();
        $book->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);
        $sheet = $book->getActiveSheet();
        $sheet->setTitle($data['exam'] === 'gs' ? 'GS' : mb_substr(trim(str_replace(['FCS ', '(ENT)'], '', $data['name'])), 0, 31));
        $rows = array_values($data['rows']);
        $sumScoring = ($data['scoring'] ?? 'sum') === 'sum';
        // "count each mark as X questions" per format: the sheet keeps every question as entered and works it out
        $counted = array_filter((array) ($data['questions'] ?? []));
        // not where the totals would change with it (Average, or "as X questions"): there each mark keeps its own columns
        if ($data['exam'] === 'gs' && $sumScoring && ! $counted) {
            $rows = self::joinParts($rows);
        }
        $stations = array_values($data['stations']);
        $col = fn (int $n) => Coordinate::stringFromColumnIndex($n);
        $text = fn (string $cell, $value) => $sheet->setCellValueExplicit($cell, (string) $value, DataType::TYPE_STRING);
        $fill = fn (string $range, string $rgb) => $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($rgb);
        $head = function (string $range, string $value, string $rgb, int $size = 11) use ($sheet, $fill, $text) {
            [$first] = explode(':', $range);
            $text($first, $value);
            [$from, $to] = array_pad(explode(':', $range), 2, null);
            if ($to !== null && $to !== $from) {
                $sheet->mergeCells($range);
            }
            $fill($range, $rgb);
            $sheet->getStyle($range)->getFont()->setBold(true)->setSize($size);
        };

        // the shape of each station: how many examiners side by side, and the questions of each case
        $shape = [];
        foreach ($stations as $station) {
            $examiners = 2;
            $questions = 0;
            $layouts = [];
            foreach ($rows as $row) {
                $cell = $row['stations'][$station['key']] ?? null;
                if (! $cell) {
                    continue;
                }
                $examiners = max($examiners, count($cell['examiners']));
                foreach ($cell['examiners'] as $m) {
                    $questions = max($questions, count($m['marks']));
                    if (! empty($m['layout']) && array_sum($m['layout']) === count($m['marks'])) {
                        $layouts[] = implode(',', $m['layout']);
                    }
                }
            }
            $cases = [];
            if ($layouts) {
                $common = array_count_values($layouts);
                arsort($common);
                $cases = array_map('intval', explode(',', (string) array_key_first($common)));
            }
            if (! $questions) {
                $cases = $data['exam'] === 'gs' ? [3, 3] : array_map(fn ($c) => count($c['questions']), ExamFormConfig::get($data['exam'], $station['format'])['cases']);
                $questions = array_sum($cases);
            }
            if (! $cases) {
                $cases = $data['exam'] === 'gs' && $questions === 6 ? [3, 3] : [$questions];
            }
            while (array_sum($cases) < $questions) {
                $cases[] = $questions - array_sum($cases);
            }
            $shape[$station['key']] = ['examiners' => $examiners, 'questions' => $questions, 'cases' => $cases];
        }

        $last = 3 + max(1, count($rows));
        $sheet->getColumnDimension('A')->setWidth(22.7);
        $head('A1', 'Pass mark %', 'FFFFFF');
        if ($data['pass_mark'] !== null) {
            $sheet->setCellValue('A2', (float) $data['pass_mark']);
        }
        $fill('A2', 'FFF2CC');
        $head('A3', 'Exam No', 'A8D08D');
        $sheet->getColumnDimension('B')->setWidth(32);
        $head('B3', 'Candidate Name', 'A8D08D');

        $c = 3;
        $blocks = [];
        foreach ($stations as $i => $station) {
            $s = $shape[$station['key']];
            $start = $c;
            $ranges = [];
            for ($e = 0; $e < $s['examiners']; $e++) {
                $head($col($c) . '2:' . $col($c) . '3', ' Examiner ' . ($e + 1), 'B4C6E7');
                $sheet->getColumnDimension($col($c))->setWidth(18);
                $c++;
                $from = $c;
                $q = 0;
                foreach ($s['cases'] as $k => $count) {
                    $head($col($c) . '2:' . $col($c + $count - 1) . '2', 'Case ' . ($k + 1), $k % 2 ? '8EAADB' : 'C55A11', 14);
                    for ($n = 0; $n < $count; $n++, $q++) {
                        // numbered by examiner and question (1.1 … 1.6, then 2.1 …), as on the officer's sheet
                        $head($col($c) . '3', ($e + 1) . '.' . ($q + 1), 'AEABAB');
                        $sheet->getColumnDimension($col($c))->setWidth(5.2);
                        $c++;
                    }
                }
                $ranges[] = [$from, $c - 1];
            }
            $title = $station['format'] === 'viva' ? $station['name'] : 'Clinical  Station ' . $station['number'];
            $head($col($start) . '1:' . $col($c - 1) . '1', $title, $i % 2 ? 'ADB9CA' : 'BF9000', 14);
            $blocks[$station['key']] = ['ranges' => $ranges, 'format' => $station['format']];
        }

        $viva = (bool) array_filter($stations, fn ($s) => $s['format'] === 'viva');
        $finals = array_merge(['Total Clinical'], $viva ? ['Total Viva'] : [], ['Total', '%', 'Grade', 'Grade']);
        $finalStart = $c;
        $head($col($c) . '1:' . $col($c + count($finals) - 1) . '2', ($sumScoring ? 'Final (sum of marks)' : 'Final') . ($counted ? ', ' . implode(', ', array_map(fn ($format, $q) => "$format as $q questions", array_keys($counted), $counted)) : ''), '00B050', $counted ? 14 : 24);
        $colour = ['Total Clinical' => '8EAADB', 'Total Viva' => '8EAADB', 'Total' => 'BDD7EE', '%' => 'AEABAB', 'Grade' => '00B050'];
        $at = [];
        foreach ($finals as $k => $label) {
            $head($col($c) . '3', $label, $colour[$label]);
            $sheet->getColumnDimension($col($c))->setWidth($label === 'Total Clinical' ? 14 : 10);
            $at[$label === 'Grade' && isset($at['Grade']) ? 'Result' : $label] = $col($c);
            $c++;
        }
        $c++;
        $helperStart = $c;
        foreach ($stations as $station) {
            $blocks[$station['key']]['points'] = $col($c);
            $blocks[$station['key']]['max'] = $col($c + 1);
            $text($col($c) . '3', $station['short'] . ' points');
            $text($col($c + 1) . '3', $station['short'] . ' out of');
            $c += 2;
        }

        $r = 4;
        foreach ($rows as $row) {
            $text("A$r", $row['number']);
            $fill("A$r", '92D050');
            $sheet->getStyle("A$r")->getFont()->setBold(true);
            $text("B$r", $row['name'] ?? '');
            foreach ($stations as $station) {
                $block = $blocks[$station['key']];
                $cell = $row['stations'][$station['key']] ?? null;
                foreach ($block['ranges'] as $e => [$from, $to]) {
                    $nameCol = $col($from - 1);
                    $fill($nameCol . $r, 'B4C6E7');
                    $fill($col($from) . $r . ':' . $col($to) . $r, $cell && ! $cell['counted'] ? 'D9D9D9' : '92D050');
                    $m = $cell['examiners'][$e] ?? null;
                    if (! $m) {
                        continue;
                    }
                    $text($nameCol . $r, $m['name']);
                    foreach (array_values($m['marks']) as $q => $value) {
                        $sheet->setCellValue($col($from + $q) . $r, (float) ($value ?? 0));
                    }
                }
                if ($cell && $cell['counted']) {
                    $all = implode(',', array_map(fn ($x) => $col($x[0]) . $r . ':' . $col($x[1]) . $r, $block['ranges']));
                    $present = implode('+', array_map(fn ($x) => '(COUNT(' . $col($x[0]) . $r . ':' . $col($x[1]) . $r . ')>0)', $block['ranges']));
                    $means = implode('+', array_map(fn ($x) => 'IFERROR(AVERAGE(' . $col($x[0]) . $r . ':' . $col($x[1]) . $r . '),0)', $block['ranges']));
                    // the highest mark of a question, as the form that was marked offers it
                    $first = $cell['examiners'][0];
                    $x = $counted[$station['format']] ?? null;
                    $scale = $first['max'] / max(1, $x ?: count($first['marks']));
                    if ($x) {
                        // each examiner counts the average of their questions × X, to the nearest whole mark
                        $each = implode('+', array_map(fn ($b) => 'IFERROR(ROUND(AVERAGE(' . $col($b[0]) . $r . ':' . $col($b[1]) . $r . ")*$x,0),0)", $block['ranges']));
                        $sheet->setCellValue($block['points'] . $r, $sumScoring ? "=$each" : "=IF(($present)=0,0,($each)/($present)*2)");
                        $sheet->setCellValue($block['max'] . $r, "=IF(($present)=0,0,$x*$scale*" . ($sumScoring ? "MAX(2,$present)" : '2') . ')');
                    } else {
                        $sheet->setCellValue($block['points'] . $r, $sumScoring ? "=SUM($all)" : "=IF(($present)=0,0,($means)/($present)*(COUNT($all)/($present))*2)");
                        $sheet->setCellValue($block['max'] . $r, $sumScoring ? "=IF(($present)=0,0,COUNT($all)/($present)*$scale*MAX(2,$present))" : "=IF(($present)=0,0,COUNT($all)/($present)*$scale*2)");
                    }
                } else {
                    $sheet->setCellValue($block['points'] . $r, 0);
                    $sheet->setCellValue($block['max'] . $r, 0);
                }
            }
            $sum = function (string $key, ?string $format) use ($blocks, $r) {
                $cells = array_map(fn ($b) => $b[$key] . $r, array_filter($blocks, fn ($b) => $format === null || $b['format'] === $format));

                return $cells ? 'SUM(' . implode(',', $cells) . ')' : '0';
            };
            $sheet->setCellValue($at['Total Clinical'] . $r, '=' . $sum('points', 'clinical'));
            if ($viva) {
                $sheet->setCellValue($at['Total Viva'] . $r, '=' . $sum('points', 'viva'));
            }
            $total = $at['Total'] . $r;
            $percent = $at['%'] . $r;
            $got = $at['Total Clinical'] . $r . ($viva ? '+' . $at['Total Viva'] . $r : '');
            $sheet->setCellValue($total, '=' . $sum('max', null));
            $sheet->setCellValue($percent, "=IF($total=0,\"\",($got)/$total*100)");
            $sheet->setCellValue($at['Grade'] . $r, "=IF($percent=\"\",\"\",$percent/10)");
            $sheet->setCellValue($at['Result'] . $r, $row['absent'] ? 'Absent'
                : "=IF($percent=\"\",\"Incomplete\",IF(\$A\$2=\"\",\"\",IF($percent>=\$A\$2-0.000001,\"Pass\",\"Fail\")))");
            $fill($at['Total Clinical'] . $r . ($viva ? ':' . $at['Total Viva'] . $r : ''), '8EAADB');
            $fill($total, 'BDD7EE');
            $fill($percent . ':' . $at['Grade'] . $r, '92D050');
            $r++;
        }

        $end = $col($finalStart + count($finals) - 1);
        $sheet->getStyle("A1:$end$last")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle("C1:$end$last")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle($at['%'] . "4:" . $at['Grade'] . $last)->getNumberFormat()->setFormatCode('0.00');
        // whole totals show as whole numbers (a "0.##" format leaves them as "518."), others to two decimals
        foreach ($rows as $i => $row) {
            foreach (['Total Clinical' => 'clinical', 'Total Viva' => 'viva', 'Total' => 'out_of'] as $heading => $field) {
                if (isset($at[$heading])) {
                    $sheet->getStyle($at[$heading] . (4 + $i))->getNumberFormat()->setFormatCode(fmod((float) ($row[$field] ?? 0), 1.0) == 0.0 ? '0' : '0.00');
                }
            }
        }
        $results = $at['Result'] . '4:' . $at['Result'] . $last;
        $rules = [];
        foreach (['Pass' => '00B050', 'Fail' => 'FF0000'] as $word => $rgb) {
            $rule = new Conditional();
            $rule->setConditionType(Conditional::CONDITION_CELLIS)->setOperatorType(Conditional::OPERATOR_EQUAL)->addCondition('"' . $word . '"');
            $rule->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($rgb);
            $rule->getStyle()->getFill()->getEndColor()->setRGB($rgb);
            $rules[] = $rule;
        }
        $sheet->getStyle($results)->setConditionalStyles($rules);
        for ($h = $helperStart; $h < $c; $h++) {
            $sheet->getColumnDimension($col($h))->setVisible(false);
        }
        $sheet->getRowDimension(1)->setRowHeight(24);
        $sheet->getRowDimension(2)->setRowHeight(30);
        $sheet->freezePane('C4');
        $sheet->setSelectedCell('C4');

        if ($overall !== null) {
            self::overallSheet($book, $overall, (string) ($data['year'] ?? ''));
            $book->setActiveSheetIndex(0);
        }

        return $book;
    }

    /**
     * General Surgery: where more than two examiners are at a candidate's station and some marked only part of the form,
     * parts that fit in one form share one examiner's columns (both names shown), so no third examiner is added. Every
     * mark stays in the sheet and the station's total is the same.
     */
    private static function joinParts(array $rows): array
    {
        $form = [];   // station => the most questions any one mark has there
        foreach ($rows as $row) {
            foreach ($row['stations'] as $key => $cell) {
                foreach ($cell['examiners'] as $m) {
                    $form[$key] = max($form[$key] ?? 0, count($m['marks']));
                }
            }
        }
        foreach ($rows as &$row) {
            foreach ($row['stations'] as $key => $cell) {
                $list = array_values($cell['examiners']);
                for ($i = 0; $i < count($list) - 1; $i++) {
                    for ($j = $i + 1; $j < count($list) && count($list) > 2;) {
                        [$a, $b] = [$list[$i], $list[$j]];
                        if (count($a['marks']) + count($b['marks']) > $form[$key]) {
                            $j++;
                            continue;
                        }
                        $list[$i] = ['name' => $a['name'] . ' / ' . $b['name'], 'marks' => array_merge($a['marks'], $b['marks']), 'total' => $a['total'] + $b['total'],
                            'max' => $a['max'] + $b['max'], 'layout' => array_merge($a['layout'] ?? [], $b['layout'] ?? [])] + $a;
                        array_splice($list, $j, 1);
                    }
                }
                $row['stations'][$key]['examiners'] = $list;
            }
        }
        unset($row);

        return $rows;
    }

    // every specialty's candidates, best first, as values: their marks are not all in this workbook
    private static function overallSheet(Spreadsheet $book, array $rows, string $year): void
    {
        $sheet = $book->createSheet();
        $sheet->setTitle('Best Overall');
        $text = fn (string $cell, $value) => $sheet->setCellValueExplicit($cell, (string) $value, DataType::TYPE_STRING);
        $fill = fn (string $range, string $rgb) => $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($rgb);
        $headings = ['Rank' => 7, 'Candidate Name' => 36, 'Candidate ID' => 15, 'Specialty' => 38, '% Marks' => 11, 'Stations marked' => 17, 'Scoring' => 11];

        $text('A1', trim("FCS $year: candidates of all specialties by % marks"));
        $sheet->mergeCells('A1:G1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $text('A2', 'As at ' . now()->format('j F Y, H:i T') . '. Each % is the one on that specialty\'s results report. Scoring shows how that report counts a station '
            . '(Sum: marks added up, out of two examiners; Average: the average of the examiners). Absent and unmarked candidates are not listed.');
        $sheet->mergeCells('A2:G2');
        $sheet->getStyle('A2')->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
        $sheet->getRowDimension(2)->setRowHeight(46);
        $col = 'A';
        foreach ($headings as $heading => $width) {
            $text($col . '3', $heading);
            $sheet->getColumnDimension($col)->setWidth($width);
            $col++;
        }
        $fill('A3:G3', 'A8D08D');
        $sheet->getStyle('A3:G3')->getFont()->setBold(true);

        $r = 4;
        foreach ($rows as $row) {
            $sheet->setCellValue("A$r", (int) $row['rank']);
            $text("B$r", $row['name']);
            $text("C$r", $row['number']);
            $text("D$r", $row['specialty']);
            $sheet->setCellValue("E$r", (float) $row['percent']);
            $sheet->setCellValue("F$r", (int) $row['stations']);
            $text("G$r", ucfirst((string) $row['scoring']));
            if ((int) $row['rank'] === 1) {
                $fill("A$r:G$r", 'FFE699');
                $sheet->getStyle("A$r:G$r")->getFont()->setBold(true);
            }
            $r++;
        }
        $last = max(4, $r - 1);
        $sheet->getStyle("A3:G$last")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle("E4:E$last")->getNumberFormat()->setFormatCode('0.00');
        foreach (["A3:A$last", "E3:G$last"] as $range) {
            $sheet->getStyle($range)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }
        $sheet->setAutoFilter("A3:G$last");
        $sheet->freezePane('A4');
        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)->setFitToWidth(1)->setFitToHeight(0)->setRowsToRepeatAtTopByStartAndEnd(3, 3);
    }
}
