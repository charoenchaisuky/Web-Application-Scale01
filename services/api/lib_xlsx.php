<?php
/**
 * lib_xlsx.php — ตัวเขียนไฟล์ Excel (.xlsx) แบบเบา
 *
 * - ใช้ ZipArchive ของ PHP (extension=zip) ถ้ามี, ถ้าไม่มีใช้ตัวเขียน ZIP สำรองในไฟล์นี้
 *   ไม่ต้องติดตั้ง Library เพิ่มผ่าน Composer
 * - รองรับ: หลาย Sheet, ข้อความ (inline string), ตัวเลข, วันที่-เวลา (Excel serial),
 *           Style ที่กำหนดไว้ล่วงหน้า, Freeze แถวหัวตาราง, AutoFilter, ความกว้างคอลัมน์
 * - ไฟล์นี้ไม่ echo อะไรออกมา (ปลอดภัยต่อการส่ง Header ดาวน์โหลด)
 */
class SimpleXlsxWriter
{
    // ดัชนี Style = ลำดับของ <xf> ใน <cellXfs> ของ styles()
    const S_DEFAULT  = 0;
    const S_HEADER   = 1; // หัวตาราง ตัวหนา พื้นฟ้าอ่อน
    const S_TEXT     = 2; // ข้อความ มีเส้นขอบ
    const S_INT      = 3; // จำนวนเต็ม จัดกลาง
    const S_WEIGHT   = 4; // #,##0.000
    const S_DATETIME = 5; // dd/mm/yyyy hh:mm (ปี พ.ศ.)
    const S_OK       = 6; // ข้อความสีเขียว จัดกลาง
    const S_LATE     = 7; // ข้อความสีแดงตัวหนา จัดกลาง
    const S_INT_LATE = 8; // จำนวนเต็มสีแดงตัวหนา จัดกลาง

    /** @var array<int, array{name:string, headers:array, rows:array, widths:array}> */
    private $sheets = [];

    /**
     * เพิ่ม Sheet
     * @param string $name    ชื่อ Sheet (ตัดเหลือ 31 ตัว, ลบอักขระต้องห้าม)
     * @param array  $headers รายชื่อหัวคอลัมน์ (string)
     * @param array  $rows    แต่ละแถว = array ของ cell: ['v' => ค่า, 't' => 's'|'n', 's' => style]
     *                        'v' = null → cell ว่าง (ยังคงมีเส้นขอบตาม style)
     * @param array  $widths  ความกว้างคอลัมน์ (ตัวอักษร) เรียงตามคอลัมน์
     */
    public function addSheet(string $name, array $headers, array $rows, array $widths = []): void
    {
        $this->sheets[] = [
            'name'    => $this->safeSheetName($name, count($this->sheets) + 1),
            'headers' => array_values($headers),
            'rows'    => $rows,
            'widths'  => array_values($widths),
        ];
    }

    /**
     * บันทึกเป็นไฟล์ .xlsx
     * @throws RuntimeException
     */
    /** true = บังคับใช้ตัวเขียน ZIP สำรอง (ใช้ตอนทดสอบเท่านั้น) */
    public static $forceBuiltinZip = false;

    public function saveTo(string $path): void
    {
        if (empty($this->sheets)) {
            throw new RuntimeException('No sheet to write');
        }

        // เตรียมไฟล์ทั้งหมดใน .xlsx (ชื่อไฟล์ภายใน => เนื้อหา XML)
        $n = count($this->sheets);
        $parts = [
            '[Content_Types].xml'        => $this->contentTypesXml($n),
            '_rels/.rels'                => $this->rootRelsXml(),
            'xl/workbook.xml'            => $this->workbookXml(),
            'xl/_rels/workbook.xml.rels' => $this->workbookRelsXml($n),
            'xl/styles.xml'              => $this->stylesXml(),
        ];
        foreach ($this->sheets as $i => $sheet) {
            $parts['xl/worksheets/sheet' . ($i + 1) . '.xml'] = $this->sheetXml($sheet);
        }

        // มี extension zip → ใช้ ZipArchive, ไม่มี → ใช้ตัวเขียน ZIP สำรองในไฟล์นี้
        if (class_exists('ZipArchive') && !self::$forceBuiltinZip) {
            $this->writeWithZipArchive($path, $parts);
        } else {
            $this->writeWithBuiltinZip($path, $parts);
        }
    }

    private function writeWithZipArchive(string $path, array $parts): void
    {
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Cannot create xlsx file: ' . $path);
        }
        foreach ($parts as $name => $data) {
            $zip->addFromString($name, $data);
        }
        if ($zip->close() !== true) {
            throw new RuntimeException('Cannot finalize xlsx file: ' . $path);
        }
    }

    /**
     * ตัวเขียน ZIP สำรอง (ไม่ต้องใช้ extension zip)
     * - บีบอัดแบบ Deflate ด้วย gzdeflate() (extension zlib) ถ้ามี, ไม่มีจะเก็บแบบไม่บีบอัด (Store)
     * - รองรับไฟล์รวมไม่เกิน 4 GB (ไม่ใช้ ZIP64) ซึ่งเพียงพอสำหรับรายงาน
     */
    private function writeWithBuiltinZip(string $path, array $parts): void
    {
        $canDeflate = function_exists('gzdeflate');

        // วัน-เวลาแบบ MS-DOS ที่ ZIP ใช้
        $now     = getdate();
        $dosTime = ($now['hours'] << 11) | ($now['minutes'] << 5) | intdiv($now['seconds'], 2);
        $dosDate = ((max(1980, $now['year']) - 1980) << 9) | ($now['mon'] << 5) | $now['mday'];

        $body    = '';
        $central = '';
        $count   = 0;

        foreach ($parts as $name => $data) {
            $crc   = crc32($data) & 0xFFFFFFFF;
            $usize = strlen($data);
            $method = 0;
            $stored = $data;

            if ($canDeflate) {
                $deflated = gzdeflate($data, 6);
                if ($deflated !== false && strlen($deflated) < $usize) {
                    $method = 8;
                    $stored = $deflated;
                }
            }
            $csize  = strlen($stored);
            $offset = strlen($body);

            // Local file header
            $body .= pack('VvvvvvVVVvv', 0x04034b50, 20, 0, $method, $dosTime, $dosDate,
                          $crc, $csize, $usize, strlen($name), 0)
                   . $name . $stored;

            // Central directory header
            $central .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0, $method, $dosTime, $dosDate,
                             $crc, $csize, $usize, strlen($name), 0, 0, 0, 0, 0, $offset)
                      . $name;
            $count++;
        }

        // End of central directory record
        $end = pack('VvvvvVVv', 0x06054b50, 0, 0, $count, $count, strlen($central), strlen($body), 0);

        if (file_put_contents($path, $body . $central . $end, LOCK_EX) === false) {
            throw new RuntimeException('Cannot write xlsx file: ' . $path);
        }
    }

    /**
     * แปลง 'Y-m-d H:i:s' (เวลาท้องถิ่นตามที่ DB ส่งมา) เป็น Excel serial date
     * ใช้ UTC ในการคำนวณเพื่อไม่ให้ Timezone ของ PHP ไปเลื่อนค่า
     */
    public static function excelDateTime(?string $ymdHis): ?float
    {
        if ($ymdHis === null || $ymdHis === '') {
            return null;
        }
        $dt = DateTime::createFromFormat('!Y-m-d H:i:s', $ymdHis, new DateTimeZone('UTC'));
        if ($dt === false) {
            return null;
        }
        return $dt->getTimestamp() / 86400 + 25569; // 25569 = 1970-01-01 ในระบบวันที่ของ Excel
    }

    // ------------------------------------------------------------------
    // XML parts
    // ------------------------------------------------------------------

    private function contentTypesXml(int $n): string
    {
        $sheets = '';
        for ($i = 1; $i <= $n; $i++) {
            $sheets .= '<Override PartName="/xl/worksheets/sheet' . $i . '.xml" '
                . 'ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . $sheets
            . '</Types>';
    }

    private function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function workbookXml(): string
    {
        $sheets = '';
        $names  = '';
        foreach ($this->sheets as $i => $sheet) {
            $id = $i + 1;
            $sheets .= '<sheet name="' . $this->esc($sheet['name']) . '" sheetId="' . $id . '" r:id="rId' . $id . '"/>';

            // ช่วงของ AutoFilter (Excel ใช้ชื่อซ่อน _xlnm._FilterDatabase)
            $lastCol = $this->colLetter(max(1, count($sheet['headers'])));
            $lastRow = count($sheet['rows']) + 1;
            $quoted  = "'" . str_replace("'", "''", $sheet['name']) . "'";
            $names  .= '<definedName name="_xlnm._FilterDatabase" localSheetId="' . $i . '" hidden="1">'
                . $this->esc($quoted . '!$A$1:$' . $lastCol . '$' . $lastRow)
                . '</definedName>';
        }
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $sheets . '</sheets>'
            . '<definedNames>' . $names . '</definedNames>'
            . '</workbook>';
    }

    private function workbookRelsXml(int $n): string
    {
        $rels = '';
        for ($i = 1; $i <= $n; $i++) {
            $rels .= '<Relationship Id="rId' . $i . '" '
                . 'Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" '
                . 'Target="worksheets/sheet' . $i . '.xml"/>';
        }
        $rels .= '<Relationship Id="rId' . ($n + 1) . '" '
            . 'Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" '
            . 'Target="styles.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . $rels
            . '</Relationships>';
    }

    private function stylesXml(): string
    {
        $font = function (string $extra = ''): string {
            return '<font>' . $extra . '<sz val="11"/><name val="Tahoma"/><family val="2"/></font>';
        };
        $border = '<border>'
            . '<left style="thin"><color rgb="FFBFBFBF"/></left>'
            . '<right style="thin"><color rgb="FFBFBFBF"/></right>'
            . '<top style="thin"><color rgb="FFBFBFBF"/></top>'
            . '<bottom style="thin"><color rgb="FFBFBFBF"/></bottom>'
            . '<diagonal/></border>';
        $center = '<alignment horizontal="center" vertical="center"/>';
        $vcenter = '<alignment vertical="center"/>';

        // [numFmtId, fontId, fillId, borderId, alignment]
        $xfs = [
            self::S_DEFAULT  => [0,   0, 0, 0, ''],
            self::S_HEADER   => [0,   1, 2, 1, '<alignment horizontal="center" vertical="center" wrapText="1"/>'],
            self::S_TEXT     => [0,   0, 0, 1, $vcenter],
            self::S_INT      => [1,   0, 0, 1, $center],
            self::S_WEIGHT   => [164, 0, 0, 1, $vcenter],
            self::S_DATETIME => [165, 0, 0, 1, $center],
            self::S_OK       => [0,   3, 0, 1, $center],
            self::S_LATE     => [0,   2, 0, 1, $center],
            self::S_INT_LATE => [1,   2, 0, 1, $center],
        ];
        $cellXfs = '';
        foreach ($xfs as $xf) {
            [$numFmt, $fontId, $fillId, $borderId, $align] = $xf;
            $cellXfs .= '<xf numFmtId="' . $numFmt . '" fontId="' . $fontId . '" fillId="' . $fillId
                . '" borderId="' . $borderId . '" xfId="0"'
                . ($numFmt ? ' applyNumberFormat="1"' : '')
                . ($fontId ? ' applyFont="1"' : '')
                . ($fillId ? ' applyFill="1"' : '')
                . ($borderId ? ' applyBorder="1"' : '')
                . ($align !== '' ? ' applyAlignment="1">' . $align . '</xf>' : '/>');
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="2">'
            . '<numFmt numFmtId="164" formatCode="#,##0.000"/>'
            // [$-1070000] = แสดงปีเป็นพุทธศักราชใน Excel
            . '<numFmt numFmtId="165" formatCode="' . $this->esc('[$-1070000]dd/mm/yyyy hh:mm') . '"/>'
            . '</numFmts>'
            . '<fonts count="4">'
            . $font()                                     // 0 ปกติ
            . $font('<b/>')                               // 1 หนา
            . $font('<b/><color rgb="FFC00000"/>')        // 2 แดงหนา
            . $font('<color rgb="FF1E7E34"/>')            // 3 เขียว
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFD9E1F2"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>' . $border . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="' . count($xfs) . '">' . $cellXfs . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }

    private function sheetXml(array $sheet): string
    {
        $colCount = max(1, count($sheet['headers']));
        $lastCol  = $this->colLetter($colCount);
        $lastRow  = count($sheet['rows']) + 1;

        // ความกว้างคอลัมน์
        $cols = '';
        foreach ($sheet['widths'] as $i => $w) {
            $c = $i + 1;
            $cols .= '<col min="' . $c . '" max="' . $c . '" width="' . (float)$w . '" customWidth="1"/>';
        }

        // แถวหัวตาราง
        $xml = '<row r="1" ht="24" customHeight="1">';
        foreach ($sheet['headers'] as $i => $h) {
            $xml .= $this->cellXml($this->colLetter($i + 1) . '1', ['v' => (string)$h, 't' => 's', 's' => self::S_HEADER]);
        }
        $xml .= '</row>';

        // แถวข้อมูล
        $r = 1;
        foreach ($sheet['rows'] as $row) {
            $r++;
            $xml .= '<row r="' . $r . '">';
            foreach (array_values($row) as $i => $cell) {
                $xml .= $this->cellXml($this->colLetter($i + 1) . $r, $cell);
            }
            $xml .= '</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheetViews><sheetView workbookViewId="0">'
            . '<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/>'
            . '</sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="15"/>'
            . ($cols !== '' ? '<cols>' . $cols . '</cols>' : '')
            . '<sheetData>' . $xml . '</sheetData>'
            . '<autoFilter ref="A1:' . $lastCol . $lastRow . '"/>'
            . '</worksheet>';
    }

    private function cellXml(string $ref, array $cell): string
    {
        $style = (int)($cell['s'] ?? self::S_DEFAULT);
        $value = $cell['v'] ?? null;
        $type  = $cell['t'] ?? 's';
        $sAttr = $style ? ' s="' . $style . '"' : '';

        if ($value === null || $value === '') {
            return '<c r="' . $ref . '"' . $sAttr . '/>';
        }

        if ($type === 'n' && is_numeric($value)) {
            // แปลงผ่าน float เพื่อให้ได้รูปแบบตัวเลขที่ Excel อ่านได้เสมอ (ไม่ขึ้นกับ locale)
            $num = rtrim(rtrim(sprintf('%.10F', (float)$value), '0'), '.');
            return '<c r="' . $ref . '"' . $sAttr . '><v>' . $num . '</v></c>';
        }

        return '<c r="' . $ref . '"' . $sAttr . ' t="inlineStr"><is><t xml:space="preserve">'
            . $this->esc((string)$value) . '</t></is></c>';
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    /** 1 → A, 11 → K, 27 → AA */
    private function colLetter(int $n): string
    {
        $s = '';
        while ($n > 0) {
            $m = ($n - 1) % 26;
            $s = chr(65 + $m) . $s;
            $n = intdiv($n - 1, 26);
        }
        return $s;
    }

    /** Escape สำหรับ XML + ตัดอักขระควบคุมที่ XML ไม่อนุญาต */
    private function esc(string $s): string
    {
        $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s);
        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** ชื่อ Sheet: ห้าม [ ] : * ? / \ และยาวไม่เกิน 31 ตัวอักษร */
    private function safeSheetName(string $name, int $index): string
    {
        $name = trim(str_replace(['[', ']', ':', '*', '?', '/', '\\'], ' ', $name));
        $name = mb_substr($name, 0, 31, 'UTF-8');
        return $name !== '' ? $name : 'Sheet' . $index;
    }
}
