<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;

/**
 * Membaca BoQ dari Excel yang strukturnya tidak baku.
 *
 * Kolom dikenali dari teks header (URAIAN, VOLUME, SATUAN, HARGA SATUAN, ...),
 * bukan dari posisi tetap. Satu file bisa berisi beberapa tabel BoQ (beberapa
 * sheet, atau beberapa pekerjaan dalam satu sheet); tiap baris header memulai
 * satu tabel. Tiap tabel menghasilkan daftar baris berurutan bertipe main/sub/item.
 */
class BoqExcelParser
{
    private const SUMMARY_PATTERN = '/^(sub\s*-?\s*total|total|jumlah|grand\s*total|ppn|pph|dibulatkan|pembulatan|terbilang)\b/i';

    private const TITLE_KEY_PATTERN = '/^(pekerjaan|nama|kegiatan|proyek|project|judul)\b/i';

    /**
     * @return array{tables: array<int, array{title:string,sheet:string,header_row:int,price_sets:array,default_price_set:int,rows:array,skipped:array,item_count:int}>}
     */
    public function parse(string $path): array
    {
        try {
            $spreadsheet = IOFactory::load($path, 0, [IOFactory::READER_XLSX, IOFactory::READER_XLS]);
        } catch (\Throwable $e) {
            throw new RuntimeException('File tidak bisa dibaca sebagai Excel (.xlsx / .xls).');
        }

        $tables = [];
        foreach ($spreadsheet->getAllSheets() as $sheet) {
            if ($sheet->getSheetState() === Worksheet::SHEETSTATE_VISIBLE) {
                array_push($tables, ...$this->parseSheet($sheet));
            }
        }

        if (! $tables) {
            throw new RuntimeException('Tabel BoQ tidak ditemukan. Pastikan ada baris header dengan kolom Uraian Pekerjaan, Volume, dan Satuan / Harga Satuan.');
        }

        return ['tables' => $tables];
    }

    private function parseSheet(Worksheet $sheet): array
    {
        $grid = $this->readGrid($sheet);

        $headers = [];
        foreach ($grid as $rowNumber => $cells) {
            if ($header = $this->headerAt($grid, $rowNumber)) {
                $headers[] = $header;
            }
        }

        $tables = [];
        foreach ($headers as $index => $header) {
            $previousEnd = $index > 0 ? $headers[$index - 1]['row'] : 0;
            $end = $headers[$index + 1]['row'] ?? PHP_INT_MAX;

            $lines = [];
            foreach ($grid as $rowNumber => $cells) {
                if ($rowNumber > $header['row'] && $rowNumber < $end && ($line = $this->readLine($cells, $header))) {
                    $lines[$rowNumber] = $line;
                }
            }

            $meta = $this->tableMeta($grid, $header['row'], $previousEnd);
            $title = $meta['title'] ?? $sheet->getTitle();
            [$rows, $skipped] = $this->classify($lines, $title);

            $itemCount = count(array_filter($rows, fn ($row) => $row['type'] === 'item'));
            if ($itemCount === 0) {
                continue;
            }

            $priceSets = [];
            $default = 0;
            foreach ($header['price_sets'] as $setIndex => $set) {
                $total = 0;
                foreach ($rows as $row) {
                    $total += $row['prices'][$setIndex]['total'] ?? 0;
                }
                $priceSets[] = ['label' => $set['label'], 'total' => $total];
                if ($total > $priceSets[$default]['total']) {
                    $default = $setIndex;
                }
            }

            $tables[] = [
                'title' => $title,
                'location' => $meta['location'],
                'sheet' => $sheet->getTitle(),
                'header_row' => $header['row'],
                'price_sets' => $priceSets,
                'default_price_set' => $default,
                'rows' => $rows,
                'skipped' => $skipped,
                'item_count' => $itemCount,
            ];
        }

        return $tables;
    }

    /**
     * @return array<int, array<int, mixed>> [baris => [kolom => nilai]], hanya sel berisi.
     */
    private function readGrid(Worksheet $sheet): array
    {
        $grid = [];
        foreach ($sheet->getRowIterator() as $row) {
            $cellIterator = $row->getCellIterator();
            $cellIterator->setIterateOnlyExistingCells(true);

            foreach ($cellIterator as $cell) {
                $value = $cell->getValue();
                if ($cell->isFormula()) {
                    // Pakai hasil hitung yang tersimpan di file; hitung ulang hanya jika tidak ada.
                    $value = $cell->getOldCalculatedValue();
                    if ($value === null) {
                        try {
                            $value = $cell->getCalculatedValue();
                        } catch (\Throwable $e) {
                            $value = null;
                        }
                    }
                }

                if ($value instanceof RichText) {
                    $value = $value->getPlainText();
                }

                if ($value === null || (is_string($value) && trim($value) === '')) {
                    continue;
                }

                $grid[$row->getRowIndex()][Coordinate::columnIndexFromString($cell->getColumn())] = $value;
            }
        }

        ksort($grid);

        return $grid;
    }

    private function headerAt(array $grid, int $rowNumber): ?array
    {
        $cells = $grid[$rowNumber];
        ksort($cells);

        $columns = ['no' => null, 'name' => null, 'volume' => null, 'unit' => null];
        $priceSets = [];
        $components = [];
        $orphanTotal = null;

        foreach ($cells as $column => $value) {
            if (! is_string($value)) {
                continue;
            }

            $text = strtolower(trim(preg_replace('/\s+/', ' ', $value)));

            if (preg_match('/^(jumlah|total|amount)|^harga (total|jumlah)/', $text)) {
                if ($components) {
                    $priceSets[] = ['prices' => $components, 'total' => $column];
                    $components = [];
                } else {
                    $orphanTotal ??= $column;
                }
            } elseif (preg_match('/harga\s*sat|unit\s*price|harsat|^harga\b|^hs\b/', $text)) {
                // Beberapa kolom harga berurutan (mis. HS MATERIAL + HS JASA) = komponen satu harga satuan.
                $components[] = $column;
            } elseif (preg_match('/^(vol|qty|kuantitas|quantity)/', $text)) {
                $columns['volume'] ??= $column;
            } elseif (preg_match('/^(sat|unit|uom)\b|^satuan/', $text)) {
                $columns['unit'] ??= $column;
            } elseif (preg_match('/^(no|nomor|no\.)$/', $text)) {
                $columns['no'] ??= $column;
            } elseif (preg_match('/uraian|pekerjaan|deskripsi|description|^item/', $text)) {
                $columns['name'] ??= $column;
            }
        }

        if ($components) {
            $priceSets[] = ['prices' => $components, 'total' => null];
        }

        if (! $columns['name'] || ! $columns['volume'] || (! $columns['unit'] && ! $priceSets)) {
            return null;
        }

        if (! $priceSets) {
            $priceSets[] = ['prices' => [], 'total' => $orphanTotal];
        }

        foreach ($priceSets as $index => $set) {
            $priceSets[$index]['label'] = $this->priceSetLabel($grid, $rowNumber, $set);
        }

        if (! $columns['no'] && $columns['name'] > 1) {
            $columns['no'] = $columns['name'] - 1;
        }

        // Kolom tanpa header di kanan kolom uraian = lanjutan uraian (sel merge / indentasi).
        $nameColumns = [$columns['name']];
        for ($column = $columns['name'] + 1; ! isset($cells[$column]) && $column < $columns['volume']; $column++) {
            $nameColumns[] = $column;
        }

        return [
            'row' => $rowNumber,
            'columns' => $columns,
            'name_columns' => $nameColumns,
            'price_sets' => $priceSets,
        ];
    }

    private function priceSetLabel(array $grid, int $headerRow, array $set): string
    {
        $columns = array_filter([...$set['prices'], $set['total']]);

        // Label di atas header, mis. "EE" / "SPH".
        foreach ([$headerRow - 1, $headerRow - 2] as $rowNumber) {
            foreach ($columns as $column) {
                $value = $grid[$rowNumber][$column] ?? null;
                if (is_string($value) && trim($value) !== '' && mb_strlen(trim($value)) <= 40 && ! str_starts_with($value, '#')) {
                    return trim($value);
                }
            }
        }

        if (! $set['prices']) {
            return 'Harga';
        }

        $names = array_map(fn ($column) => $this->text($grid[$headerRow][$column]), $set['prices']);

        return implode(' + ', $names) . ' (kolom ' . Coordinate::stringFromColumnIndex($set['prices'][0]) . ')';
    }

    /**
     * Judul dan lokasi pekerjaan dari blok di atas header,
     * mis. baris "PEKERJAAN | <judul>" dan "LOKASI | <lokasi>".
     *
     * @return array{title:?string,location:?string}
     */
    private function tableMeta(array $grid, int $headerRow, int $previousEnd): array
    {
        $title = null;
        $location = null;
        $fallback = null;

        for ($rowNumber = $headerRow - 1; $rowNumber > max($previousEnd, $headerRow - 10); $rowNumber--) {
            $texts = array_values(array_filter(array_map(
                fn ($value) => is_string($value) ? trim($value) : '',
                $grid[$rowNumber] ?? []
            )));

            if (count($texts) >= 2 && mb_strlen($texts[0]) <= 20) {
                if (preg_match(self::TITLE_KEY_PATTERN, $texts[0])) {
                    $title ??= $this->text($texts[1]);
                } elseif (preg_match('/^(lokasi|location|alamat)\b/i', $texts[0])) {
                    $location ??= $this->text($texts[1]);
                }
                continue;
            }

            foreach ($texts as $text) {
                if ($fallback === null && mb_strlen($text) >= 15) {
                    // Sel judul multi-baris: ambil baris "PEKERJAAN ...", jika tidak ada ambil baris pertama.
                    $parts = array_values(array_filter(array_map('trim', preg_split('/\R/', $text))));
                    $match = array_values(array_filter($parts, fn ($part) => preg_match(self::TITLE_KEY_PATTERN, $part)));
                    $fallback = $this->text($match[0] ?? $parts[0]);
                }
            }
        }

        return ['title' => $title ?? $fallback, 'location' => $location];
    }

    private function readLine(array $cells, array $header): ?array
    {
        $columns = $header['columns'];

        $name = '';
        foreach ($header['name_columns'] as $column) {
            $name = $this->text($cells[$column] ?? null);
            if ($name !== '') {
                break;
            }
        }

        if ($name === '') {
            return null;
        }

        $volume = $this->number($cells[$columns['volume']] ?? null);
        $unit = $columns['unit'] ? $this->text($cells[$columns['unit']] ?? null) : '';

        $prices = [];
        $hasPrice = false;
        foreach ($header['price_sets'] as $set) {
            $price = null;
            foreach ($set['prices'] as $column) {
                $component = $this->number($cells[$column] ?? null);
                if ($component !== null) {
                    $price = ($price ?? 0) + $component;
                }
            }
            $total = $set['total'] ? $this->number($cells[$set['total']] ?? null) : null;

            if ($price !== null || $total !== null) {
                $hasPrice = true;
            }
            if ($total === null && $price !== null && $volume !== null) {
                $total = $volume * $price;
            }
            if ($price === null && $total !== null && $volume) {
                $price = $total / $volume;
            }

            $prices[] = ['price' => round((float) $price, 2), 'total' => round((float) $total, 2)];
        }

        return [
            'no' => $columns['no'] ? $this->numbering($cells[$columns['no']] ?? null) : '',
            'name' => $name,
            'volume' => $volume,
            'unit' => $unit,
            'prices' => $prices,
            'is_item' => $volume !== null && ($unit !== '' || $hasPrice),
        ];
    }

    /**
     * @return array{0: array, 1: array}
     */
    private function classify(array $lines, string $title): array
    {
        $rows = [];
        $skipped = [];
        $rowNumbers = array_keys($lines);

        $mainStyle = null;
        $mainCount = 0;
        $mainSegments = 0;
        $chainRow = null;      // baris Excel terakhir dari item + baris keterangannya

        foreach ($rowNumbers as $position => $rowNumber) {
            $line = $lines[$rowNumber];

            if (preg_match(self::SUMMARY_PATTERN, $line['name'])) {
                $skipped[] = ['row' => $rowNumber, 'text' => $line['name'], 'reason' => 'Baris subtotal / total'];
                $chainRow = null;
                continue;
            }

            if ($line['is_item']) {
                if ($mainStyle === null) {
                    $rows[] = $this->heading('main', $title, $rowNumber);
                    $mainStyle = 'implicit';
                }

                $rows[] = [
                    'type' => 'item',
                    'row' => $rowNumber,
                    'name' => $line['name'],
                    'volume' => $line['volume'],
                    'unit' => $line['unit'],
                    'prices' => $line['prices'],
                ];
                $chainRow = $rowNumber;
                continue;
            }

            [$style, $segments, $value] = $this->numberingStyle($line['no'], $mainStyle);

            if ($style === 'other') {
                // Kode item (mis. ITMTR3006) tanpa volume: bukan judul.
                $skipped[] = ['row' => $rowNumber, 'text' => $line['name'], 'reason' => 'Tanpa volume'];
                $chainRow = null;
                continue;
            }

            if ($style === 'none' && ! $this->isUppercase($line['name'])) {
                // Baris teks yang menempel di bawah item = keterangan item itu; tidak diimpor.
                if ($chainRow === $rowNumber - 1) {
                    $skipped[] = ['row' => $rowNumber, 'text' => $line['name'], 'reason' => 'Keterangan item'];
                    $chainRow = $rowNumber;
                    continue;
                }

                $next = $lines[$rowNumbers[$position + 1] ?? -1] ?? null;
                if (! $next || ! $next['is_item']) {
                    $skipped[] = ['row' => $rowNumber, 'text' => $line['name'], 'reason' => 'Tanpa nomor dan volume'];
                    $chainRow = null;
                    continue;
                }
            }

            $chainRow = null;

            if ($mainStyle === null || $mainStyle === 'implicit') {
                $isMain = true;
            } elseif ($style === 'compound') {
                $isMain = $mainStyle === 'compound' && $segments <= $mainSegments;
            } elseif ($style === 'roman') {
                $isMain = $mainStyle === 'roman' && $value === $mainCount + 1;
            } else {
                $isMain = $style === $mainStyle;
            }

            if ($isMain) {
                $mainStyle = $style;
                $mainSegments = $segments;
                $mainCount++;
            }

            $rows[] = $this->heading($isMain ? 'main' : 'sub', $line['name'], $rowNumber);
        }

        return [$this->pruneEmptyHeadings($rows, $skipped), $skipped];
    }

    private function heading(string $type, string $name, int $rowNumber): array
    {
        return ['type' => $type, 'row' => $rowNumber, 'name' => $name, 'volume' => null, 'unit' => '', 'prices' => []];
    }

    private function pruneEmptyHeadings(array $rows, array &$skipped): array
    {
        $keep = [];
        $hasItemBelow = false;       // item di bawah heading yang sedang dicek
        $mainHasItem = false;

        // Jalan dari bawah: sub dipertahankan jika ada item sebelum heading berikutnya,
        // main dipertahankan jika ada item sebelum main berikutnya.
        foreach (array_reverse($rows, true) as $index => $row) {
            if ($row['type'] === 'item') {
                $hasItemBelow = true;
                $mainHasItem = true;
                $keep[$index] = true;
            } elseif ($row['type'] === 'sub') {
                $keep[$index] = $hasItemBelow;
                $hasItemBelow = false;
            } else {
                $keep[$index] = $mainHasItem;
                $hasItemBelow = false;
                $mainHasItem = false;
            }
        }

        $result = [];
        foreach ($rows as $index => $row) {
            if ($keep[$index]) {
                $result[] = $row;
            } else {
                $skipped[] = ['row' => $row['row'], 'text' => $row['name'], 'reason' => 'Judul tanpa item'];
            }
        }

        usort($skipped, fn ($a, $b) => $a['row'] <=> $b['row']);

        return $result;
    }

    /**
     * @return array{0:string,1:int,2:int} [gaya, jumlah segmen, nilai urut]
     */
    private function numberingStyle(string $no, ?string $mainStyle): array
    {
        $no = trim($no, " .)\t");
        if ($no === '') {
            return ['none', 0, 0];
        }

        $segments = preg_split('/[.\-\/]/', $no, -1, PREG_SPLIT_NO_EMPTY);
        if (count($segments) > 1 && mb_strlen($no) <= 12) {
            return ['compound', count($segments), 0];
        }

        if (ctype_digit($no)) {
            return ['digit', 1, (int) $no];
        }

        if (preg_match('/^[A-Za-z]$/', $no) && $mainStyle === 'alpha') {
            return ['alpha', 1, ord(strtoupper($no)) - 64];
        }

        if (preg_match('/^[IVXLCDM]+$/i', $no)) {
            return ['roman', 1, $this->romanValue($no)];
        }

        if (preg_match('/^[A-Za-z]$/', $no)) {
            return ['alpha', 1, ord(strtoupper($no)) - 64];
        }

        return ['other', 1, 0];
    }

    private function romanValue(string $roman): int
    {
        $map = ['I' => 1, 'V' => 5, 'X' => 10, 'L' => 50, 'C' => 100, 'D' => 500, 'M' => 1000];
        $total = 0;
        $previous = 0;

        foreach (array_reverse(str_split(strtoupper($roman))) as $char) {
            $current = $map[$char];
            $total += $current < $previous ? -$current : $current;
            $previous = $current;
        }

        return $total;
    }

    /**
     * Teks kapital semua (minimal 4 huruf) dianggap judul, bukan spesifikasi.
     */
    private function isUppercase(string $text): bool
    {
        $letters = preg_replace('/[^\p{L}]/u', '', $text);

        return mb_strlen($letters) >= 4 && mb_strtoupper($letters) === $letters;
    }

    private function text(mixed $value): string
    {
        if ($value === null || is_bool($value)) {
            return '';
        }

        $text = trim(preg_replace('/\s+/u', ' ', (string) $value));

        return str_starts_with($text, '#') ? '' : $text;
    }

    private function numbering(mixed $value): string
    {
        if (is_float($value) && floor($value) == $value) {
            return (string) (int) $value;
        }

        return $this->text($value);
    }

    private function number(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        if (! is_string($value)) {
            return null;
        }

        $text = trim(preg_replace('/^rp\.?/i', '', trim($value)));
        $text = str_replace(' ', '', $text);
        if ($text === '' || ! preg_match('/^-?[\d.,]+$/', $text)) {
            return null;
        }

        $lastDot = strrpos($text, '.');
        $lastComma = strrpos($text, ',');

        if ($lastDot !== false && $lastComma !== false) {
            // Pemisah yang muncul terakhir = desimal.
            [$thousand, $decimal] = $lastComma > $lastDot ? ['.', ','] : [',', '.'];
            $text = str_replace($decimal, '.', str_replace($thousand, '', $text));
        } elseif ($lastComma !== false) {
            $text = preg_match('/^-?\d{1,3}(,\d{3})+$/', $text) ? str_replace(',', '', $text) : str_replace(',', '.', $text);
        } elseif (preg_match('/^-?\d{1,3}(\.\d{3})+$/', $text)) {
            $text = str_replace('.', '', $text);
        }

        return is_numeric($text) ? (float) $text : null;
    }
}
