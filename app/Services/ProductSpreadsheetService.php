<?php

namespace App\Services;

use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

class ProductSpreadsheetService
{
    /** @var list<string> */
    public const HEADERS = [
        'Tên sản phẩm', 'Slug', 'SKU sản phẩm', 'Danh mục', 'Thương hiệu',
        'Giá niêm yết (đ)', 'Giá khuyến mãi (đ)', 'Thời hạn bảo hành, tháng',
        'Khối lượng (gram)', 'Dung lượng pin (mAh)', 'Dung lượng pin (Wh)',
        'Kích thước màn hình (inch)', 'Tổng đã bán', 'Đang hiển thị / kinh doanh',
    ];

    /** @param list<string> $categories @param list<string> $brands */
    public function template(array $categories, array $brands): string
    {
        return $this->workbook([
            'Sản phẩm' => [self::HEADERS],
            'Danh mục' => [['Danh mục'], ...array_map(fn (string $value): array => [$value], $categories)],
            'Thương hiệu' => [['Thương hiệu'], ...array_map(fn (string $value): array => [$value], $brands)],
            'Hướng dẫn' => [['Nội dung'], ['SKU sản phẩm được lưu dạng văn bản.'], ['Ô kỹ thuật để trống sẽ lưu NULL.'], ['Để trống bảo hành = 12 tháng; nhập 0 = không bảo hành.'], ['Brand trống = chưa có thương hiệu.'], ['Sản phẩm mới được tạo với một biến thể mặc định, tồn kho 0.']],
        ], true);
    }

    /** @param list<array{row: int, values: list<string>, errors?: list<array{column: string, message: string}>}> $rows */
    public function errorReport(array $rows): string
    {
        $header = [...self::HEADERS, 'Số dòng', 'Lý do lỗi'];
        $sheetRows = [$header];
        foreach ($rows as $row) {
            $reasons = implode('; ', array_map(fn (array $error): string => $error['column'].': '.$error['message'], $row['errors'] ?? []));
            $sheetRows[] = [...$row['values'], (string) $row['row'], $reasons];
        }

        return $this->workbook(['Lỗi nhập' => $sheetRows], false);
    }

    /**
     * Tạo tệp Excel (.xlsx) nhiều sheet thuần PHP từ mảng dữ liệu.
     *
     * @param  array<string, list<list<scalar|null>>>  $sheets
     */
    public function exportWorkbook(array $sheets): string
    {
        $normalized = [];
        foreach ($sheets as $sheetName => $rows) {
            $cleaned = preg_replace('/[\\\\\\/\\?\\*\\[\\]:]/u', '-', (string) $sheetName);
            $safeName = mb_substr(trim($cleaned !== null && $cleaned !== '' ? $cleaned : 'Sheet'), 0, 31);
            $normalized[$safeName] = array_map(
                static fn (array $row): array => array_map(static fn (mixed $cell): string => (string) ($cell ?? ''), $row),
                $rows,
            );
        }

        return $this->workbook($normalized, false);
    }

    /** @return list<array{row: int, values: list<string>}> */
    public function read(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Không đọc được tệp Excel.');
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        $zip->close();
        if ($sheetXml === false) {
            throw new RuntimeException('Tệp không có trang tính Excel hợp lệ.');
        }

        $sharedStrings = [];
        if ($sharedXml !== false) {
            $shared = simplexml_load_string($sharedXml);
            if ($shared instanceof SimpleXMLElement) {
                foreach ($shared->si as $item) {
                    $texts = $item->xpath('.//*[local-name()="t"]') ?: [];
                    $sharedStrings[] = implode('', array_map('strval', $texts));
                }
            }
        }

        $sheet = simplexml_load_string($sheetXml);
        if (! $sheet instanceof SimpleXMLElement) {
            throw new RuntimeException('Không phân tích được dữ liệu trong tệp Excel.');
        }

        $rows = [];
        $headers = [];
        foreach ($sheet->sheetData->row ?? [] as $xmlRow) {
            $number = (int) ($xmlRow['r'] ?? 0);
            $values = array_fill(0, count(self::HEADERS), '');
            foreach ($xmlRow->c ?? [] as $cell) {
                $reference = (string) ($cell['r'] ?? '');
                preg_match('/^[A-Z]+/', $reference, $letters);
                if (! isset($letters[0])) {
                    continue;
                }
                $column = $this->columnIndex($letters[0]);
                if ($column >= count(self::HEADERS)) {
                    continue;
                }

                $type = (string) ($cell['t'] ?? '');
                $inlineTexts = $cell->xpath('.//*[local-name()="t"]') ?: [];
                $value = $type === 'inlineStr' ? implode('', array_map('strval', $inlineTexts)) : (string) ($cell->v ?? '');
                if ($type === 's') {
                    $value = $sharedStrings[(int) $value] ?? '';
                }
                $values[$column] = $value;
            }

            if ($number === 1) {
                $headers = $values;

                continue;
            }
            if ($number < 2) {
                continue;
            }

            if (count(array_filter($values, fn (string $value): bool => trim($value) !== '')) > 0) {
                $rows[] = ['row' => $number, 'values' => $values];
            }
        }

        $headerAliases = [
            7 => ['Thời hạn bảo hành (tháng)', 'Thời hạn bảo hành, tháng'],
            13 => ['Đang hiển thị', 'Đang hiển thị / kinh doanh'],
        ];
        foreach (self::HEADERS as $index => $expectedHeader) {
            $actualHeader = preg_replace('/\s+/u', ' ', trim($headers[$index] ?? '')) ?? trim($headers[$index] ?? '');
            $acceptedHeaders = $headerAliases[$index] ?? [$expectedHeader];
            if (! in_array($actualHeader, $acceptedHeaders, true)) {
                throw new RuntimeException('Tiêu đề cột "'.$actualHeader.'" không đúng mẫu ở cột '.($index + 1).'. Vui lòng dùng file mẫu hoặc đổi đúng tên cột.');
            }
        }

        return $rows;
    }

    /** @param array<string, list<list<string>>> $sheets */
    private function workbook(array $sheets, bool $withValidation): string
    {
        $zip = new ZipArchive;
        $path = tempnam(sys_get_temp_dir(), 'product-xlsx-');
        if ($path === false || $zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Không thể tạo tệp Excel.');
        }

        $names = array_keys($sheets);
        $overrides = '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        $workbookSheets = '';
        $relationships = '';
        foreach ($names as $index => $name) {
            $id = $index + 1;
            $overrides .= '<Override PartName="/xl/worksheets/sheet'.$id.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $workbookSheets .= '<sheet name="'.$this->xml($name).'" sheetId="'.$id.'" r:id="rId'.$id.'"/>';
            $relationships .= '<Relationship Id="rId'.$id.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$id.'.xml"/>';
        }
        $relationships .= '<Relationship Id="rId'.(count($names) + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'.$overrides.'</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $definedNames = $withValidation
            ? '<definedNames><definedName name="CategoryList">&apos;Danh mục&apos;!$A$2:$A$'.max(2, count($sheets['Danh mục'])).'</definedName><definedName name="BrandList">&apos;Thương hiệu&apos;!$A$2:$A$'.max(2, count($sheets['Thương hiệu'])).'</definedName></definedNames>'
            : '';
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>'.$workbookSheets.'</sheets>'.$definedNames.'</workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'.$relationships.'</Relationships>');
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="1"><font><sz val="11"/><name val="Calibri"/></font></fonts><fills count="1"><fill><patternFill patternType="none"/></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="49" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>');

        foreach ($sheets as $index => $rows) {
            $sheetId = array_search($index, $names, true) + 1;
            $xmlRows = '';
            foreach ($rows as $rowIndex => $values) {
                $cells = '';
                foreach ($values as $column => $value) {
                    $reference = $this->columnName($column + 1).($rowIndex + 1);
                    $cells .= '<c r="'.$reference.'" t="inlineStr"><is><t xml:space="preserve">'.$this->xml((string) $value).'</t></is></c>';
                }
                $xmlRows .= '<row r="'.($rowIndex + 1).'">'.$cells.'</row>';
            }

            $validation = '';
            if ($withValidation && $sheetId === 1) {
                $validation = '<dataValidations count="2"><dataValidation type="list" allowBlank="1" showErrorMessage="1" sqref="D2:D2001"><formula1>CategoryList</formula1></dataValidation><dataValidation type="list" allowBlank="1" showErrorMessage="1" sqref="E2:E2001"><formula1>BrandList</formula1></dataValidation></dataValidations>';
            }

            $columns = $withValidation && $sheetId === 1 ? '<col min="3" max="3" style="1"/>' : '';
            $zip->addFromString('xl/worksheets/sheet'.$sheetId.'.xml', '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><cols>'.$columns.'</cols><sheetData>'.$xmlRows.'</sheetData>'.$validation.'</worksheet>');
        }

        $zip->close();
        $contents = file_get_contents($path);
        @unlink($path);
        if ($contents === false) {
            throw new RuntimeException('Không thể hoàn tất tệp Excel.');
        }

        return $contents;
    }

    private function xml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function columnIndex(string $letters): int
    {
        $index = 0;
        foreach (str_split($letters) as $letter) {
            $index = $index * 26 + ord($letter) - 64;
        }

        return $index - 1;
    }

    private function columnName(int $index): string
    {
        $name = '';
        while ($index > 0) {
            $index--;
            $name = chr(65 + ($index % 26)).$name;
            $index = intdiv($index, 26);
        }

        return $name;
    }
}
