<?php

namespace App\Excel;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class Workbook
{
    private const CELL_MAX = 32767;

    public const COLUMNS = [
        ['id', 'ID'],
        ['title', 'Заголовок'],
        ['rooms', 'Комнат'],
        ['area_m2', 'Площадь, м²'],
        ['floor', 'Этаж'],
        ['floors', 'Этажей'],
        ['district', 'Район'],
        ['address', 'Адрес'],
        ['complex', 'ЖК'],
        ['price_som', 'Цена, сом'],
        ['price_usd', 'Цена, $'],
        ['period', 'Период'],
        ['ownership', 'Тип'],
        ['series', 'Серия'],
        ['condition', 'Состояние'],
        ['furniture', 'Мебель'],
        ['rental_term', 'Срок аренды'],
        ['phone', 'Телефон'],
        ['posted', 'Добавлено'],
        ['upped', 'Поднято'],
        ['views', 'Просмотры'],
        ['photos', 'Фото'],
        ['url', 'Ссылка'],
        ['status', 'Статус'],
        ['first_seen_at', 'Первый раз'],
        ['last_seen_at', 'Последний раз'],
        ['description', 'Описание'],
    ];

    public function __construct(
        private readonly string $path,
        private readonly string $sheetName = 'квартиры',
    ) {}

    public function upsert(array $listings, bool $markMissingAsClosed = true): array
    {
        $existing = $this->loadRows();
        $seenIds = [];
        $stats = ['new' => 0, 'updated' => 0, 'closed' => 0, 'total_active' => 0];
        $now = now()->format('Y-m-d H:i:s');

        foreach ($listings as $listing) {
            $row = $this->listingToRow($listing);
            $id = $row['id'];
            if ($id === '') {
                continue;
            }
            $seenIds[$id] = true;
            $prev = $existing[$id] ?? null;
            if ($prev === null) {
                $row['status'] = 'new';
                $existing[$id] = $row;
                $stats['new']++;
            } else {
                $first = (string) ($prev['first_seen_at'] ?: $row['first_seen_at']);
                $merged = $prev;
                foreach ($row as $k => $v) {
                    if ($v !== '' && $v !== null) {
                        $merged[$k] = $v;
                    }
                }
                $merged['id'] = $id;
                $merged['status'] = 'active';
                $merged['first_seen_at'] = $first;
                $merged['last_seen_at'] = $row['last_seen_at'];
                $existing[$id] = $merged;
                $stats['updated']++;
            }
        }

        if ($markMissingAsClosed) {
            foreach ($existing as $id => $row) {
                if (isset($seenIds[$id])) {
                    continue;
                }
                if (($row['status'] ?? '') === 'closed') {
                    continue;
                }
                $existing[$id]['status'] = 'closed';
                $existing[$id]['last_seen_at'] = $now;
                $stats['closed']++;
            }
        }

        $stats['total_active'] = 0;
        foreach ($existing as $row) {
            if (in_array($row['status'] ?? '', ['new', 'active'], true)) {
                $stats['total_active']++;
            }
        }

        $this->saveRows($existing);

        return $stats;
    }

    public function loadRows(): array
    {
        if (! is_file($this->path)) {
            return [];
        }

        $spreadsheet = IOFactory::load($this->path);
        $sheet = $spreadsheet->getSheetByName($this->sheetName) ?? $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, false);
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        if ($rows === []) {
            return [];
        }
        $headers = array_map(fn ($h) => trim((string) ($h ?? '')), $rows[0]);
        $titleToKey = [];
        foreach (self::COLUMNS as [$key, $title]) {
            $titleToKey[$title] = $key;
        }
        $headerKeys = array_column(self::COLUMNS, 0);
        $keyIndex = [];
        foreach ($headers as $i => $h) {
            if (in_array($h, $headerKeys, true)) {
                $keyIndex[$h] = $i;
            } elseif (isset($titleToKey[$h])) {
                $keyIndex[$titleToKey[$h]] = $i;
            }
        }
        if (! isset($keyIndex['id'])) {
            return [];
        }

        $result = [];
        for ($r = 1; $r < count($rows); $r++) {
            $row = $rows[$r];
            $rawId = $row[$keyIndex['id']] ?? null;
            if ($rawId === null || trim((string) $rawId) === '') {
                continue;
            }
            $id = trim((string) $rawId);
            $item = [];
            foreach ($headerKeys as $key) {
                if (isset($keyIndex[$key]) && array_key_exists($keyIndex[$key], $row)) {
                    $val = $row[$keyIndex[$key]];
                    $item[$key] = $val === null ? '' : $val;
                } else {
                    $item[$key] = '';
                }
            }
            $item['id'] = $id;
            $result[$id] = $item;
        }

        return $result;
    }

    public function saveRows(array $rowsById): void
    {
        $dir = dirname($this->path);
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(mb_substr($this->sheetName, 0, 31));

        $headerFill = [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => '1F4E79'],
        ];
        $headerFont = [
            'color' => ['rgb' => 'FFFFFF'],
            'bold' => true,
        ];

        foreach (self::COLUMNS as $i => [, $title]) {
            $cell = $sheet->getCell([$i + 1, 1]);
            $cell->setValue($title);
            $cell->getStyle()->getFill()->applyFromArray($headerFill);
            $cell->getStyle()->getFont()->applyFromArray($headerFont);
            $cell->getStyle()->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $cell->getStyle()->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            $cell->getStyle()->getAlignment()->setWrapText(true);
        }

        $active = [];
        $closed = [];
        $other = [];
        foreach ($rowsById as $row) {
            $status = (string) ($row['status'] ?? '');
            if (in_array($status, ['new', 'active', ''], true)) {
                $active[] = $row;
            } elseif ($status === 'closed') {
                $closed[] = $row;
            } else {
                $other[] = $row;
            }
        }
        $ordered = array_merge($this->byPrice($active), $this->byPrice($other), $this->byPrice($closed));

        $wrapCols = ['title' => true, 'address' => true, 'description' => true];
        $keys = array_column(self::COLUMNS, 0);
        $urlIdx = array_search('url', $keys, true) + 1;
        $closedFill = 'F4CCCC';
        $newFill = 'D9EAD3';

        foreach ($ordered as $rIdx => $row) {
            $excelRow = $rIdx + 2;
            foreach ($keys as $cIdx => $key) {
                $val = $this->clip($row[$key] ?? '');
                $cell = $sheet->getCell([$cIdx + 1, $excelRow]);
                $cell->setValue($val);
                $align = $cell->getStyle()->getAlignment();
                $align->setVertical($key === 'description' ? Alignment::VERTICAL_TOP : Alignment::VERTICAL_CENTER);
                $align->setWrapText(isset($wrapCols[$key]));
                if ($key === 'url' && $val) {
                    $cell->getHyperlink()->setUrl((string) $val);
                    $cell->getStyle()->getFont()->setColor(new Color('0563C1'));
                    $cell->getStyle()->getFont()->setUnderline(Font::UNDERLINE_SINGLE);
                }
            }
            $desc = (string) ($row['description'] ?? '');
            if ($desc !== '') {
                $lines = max(2, min(20, substr_count($desc, "\n") + 1));
                $sheet->getRowDimension($excelRow)->setRowHeight(min(240, 15 * $lines));
            }
            $status = (string) ($row['status'] ?? '');
            $fillRgb = $status === 'closed' ? $closedFill : ($status === 'new' ? $newFill : null);
            if ($fillRgb) {
                for ($c = 1; $c <= count($keys); $c++) {
                    if ($c === $urlIdx && ! empty($row['url'])) {
                        continue;
                    }
                    $sheet->getCell([$c, $excelRow])->getStyle()->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()->setRGB($fillRgb);
                }
            }
        }

        $widths = [
            'A' => 28, 'B' => 34, 'C' => 10, 'D' => 12, 'E' => 8, 'F' => 10, 'G' => 16,
            'H' => 42, 'I' => 16, 'J' => 12, 'K' => 10, 'L' => 10, 'M' => 16, 'N' => 12,
            'O' => 16, 'P' => 22, 'Q' => 16, 'R' => 18, 'S' => 22, 'T' => 22, 'U' => 12,
            'V' => 8, 'W' => 44, 'X' => 10, 'Y' => 18, 'Z' => 18, 'AA' => 60,
        ];
        foreach ($widths as $letter => $width) {
            $sheet->getColumnDimension($letter)->setWidth($width);
        }

        $lastCol = Coordinate::stringFromColumnIndex(count($keys));
        $sheet->setAutoFilter("A1:{$lastCol}".max(1, count($ordered) + 1));
        $sheet->freezePane('A2');
        $sheet->getRowDimension(1)->setRowHeight(22);

        $writer = new Xlsx($spreadsheet);
        $writer->save($this->path);
        $spreadsheet->disconnectWorksheets();
    }

    private function listingToRow(array $listing): array
    {
        $now = now()->format('Y-m-d H:i:s');

        return [
            'id' => (string) ($listing['id'] ?? ''),
            'title' => $listing['title'] ?? '',
            'rooms' => $listing['rooms'] ?? '',
            'area_m2' => $listing['area_m2'] ?? '',
            'floor' => $listing['floor'] ?? '',
            'floors' => $listing['floors'] ?? '',
            'district' => $listing['district'] ?? '',
            'address' => $listing['address'] ?? '',
            'complex' => $listing['complex'] ?? '',
            'price_som' => $listing['price_som'] ?? '',
            'price_usd' => $listing['price_usd'] ?? '',
            'period' => $listing['period'] ?? '',
            'ownership' => $listing['ownership'] ?? '',
            'series' => $listing['series'] ?? '',
            'condition' => $listing['condition'] ?? '',
            'furniture' => $listing['furniture'] ?? '',
            'rental_term' => $listing['rental_term'] ?? '',
            'phone' => $listing['phone'] ?? '',
            'posted' => $listing['posted'] ?? '',
            'upped' => $listing['upped'] ?? '',
            'views' => $listing['views'] ?? '',
            'photos' => $listing['photos'] ?? '',
            'url' => $listing['url'] ?? '',
            'status' => 'active',
            'first_seen_at' => $now,
            'last_seen_at' => $now,
            'description' => $this->clip($listing['description'] ?? ''),
        ];
    }

    private function byPrice(array $rows): array
    {
        usort($rows, function ($a, $b) {
            $pa = is_numeric($a['price_som'] ?? null) ? (int) $a['price_som'] : 10 ** 12;
            $pb = is_numeric($b['price_som'] ?? null) ? (int) $b['price_som'] : 10 ** 12;
            if ($pa === $pb) {
                return strcmp((string) ($a['district'] ?? ''), (string) ($b['district'] ?? ''));
            }

            return $pa <=> $pb;
        });

        return $rows;
    }

    private function clip(mixed $value): mixed
    {
        if (is_string($value) && mb_strlen($value) > self::CELL_MAX) {
            return mb_substr($value, 0, self::CELL_MAX - 12)."\n…[обрезано]";
        }

        return $value;
    }
}
