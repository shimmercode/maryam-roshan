<?php
declare(strict_types=1);

namespace App\Services\Import;

use RuntimeException;

/**
 * خواننده استریمی XLSX/XLSM — بدون بارگذاری کل فایل در حافظه.
 *
 * طراحی (طبق الزام جادوگر ورود اطلاعات):
 *  - ZipArchive برای باز کردن بسته (read-only)؛
 *  - XMLReader روی XML استخراج‌شدهٔ شیت (نه DOM، نه SimpleXML کل فایل)؛
 *  - جدول shared strings یک‌بار و با سقف ایمنی ساخته می‌شود؛
 *  - هر بار فقط یک ردیف در حافظه است؛ ردیف‌های قبلی رها می‌شوند.
 *
 * XLSM (ماکرو) همان ساختار OOXML را دارد؛ محتوای vbaProject خوانده نمی‌شود.
 */
final class XlsxStreamingReader
{
    private const SHARED_STRINGS_CAP = 1500000;

    private string $path;
    /** @var \ZipArchive|null */
    private $zip = null;
    private string $sheetXml = '';
    /** @var string[] */
    private array $shared = [];
    /** @var array<int, bool> style index → is-date */
    private array $dateStyles = [];
    private string $tmpSheet = '';

    public function __construct(string $path)
    {
        $this->path = $path;
        if (!class_exists(\ZipArchive::class)) {
            throw new RuntimeException('پسوند zip در دسترس نیست.');
        }
        $zip = new \ZipArchive();
        if ($zip->open($path, \ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('فایل XLSX قابل باز شدن نیست (zip خراب یا رمزگذاری‌شده).');
        }
        $this->zip = $zip;
        $this->sheetXml = $this->resolveSheetPath();
        $this->loadDateStyles();
        $this->loadSharedStrings();
    }

    public function __destruct()
    {
        $this->close();
    }

    public function close(): void
    {
        if ($this->tmpSheet !== '' && is_file($this->tmpSheet)) {
            @unlink($this->tmpSheet);
            $this->tmpSheet = '';
        }
        if ($this->zip !== null) {
            @$this->zip->close();
            $this->zip = null;
        }
    }

    /**
     * تعداد کل ردیف‌های شیت (شمارش سریع برای درصد پیشرفت) — یک پیمایش دیگر.
     */
    public function countRows(): int
    {
        $n = 0;
        foreach ($this->rows(0, PHP_INT_MAX, true) as $row) {
            if ($row !== []) {
                $n++;
            }
        }
        return $n;
    }

    /**
     * @param int $skip  ردیف‌های ابتدایی نادیده گرفته می‌شوند (ازسرگیری)
     * @param int $limit سقف ردیف پس از skip
     * @param bool $onlyCount حالت شمارش (مقادیر کامل نمی‌خواهیم — ولی parse می‌شود)
     * @return \Generator<int, array<int, string>> کلید = شاخص ستون (0 بر پایه)
     */
    public function rows(int $skip = 0, int $limit = PHP_INT_MAX, bool $onlyCount = false): \Generator
    {
        $reader = new \XMLReader();
        $xmlPath = $this->materializeSheet();
        if (!$reader->open($xmlPath, null, LIBXML_NONET | LIBXML_COMPACT)) {
            throw new RuntimeException('XML شیت قابل خواندن نیست.');
        }

        $seen = 0;
        $yielded = 0;
        $rowCells = [];
        $inRow = false;

        try {
            while ($reader->read()) {
                if ($reader->nodeType === \XMLReader::ELEMENT && $reader->localName === 'row') {
                    $inRow = true;
                    $rowCells = [];
                    continue;
                }
                if (!$inRow) {
                    continue;
                }
                if ($reader->nodeType === \XMLReader::ELEMENT && $reader->localName === 'c') {
                    $ref = $reader->getAttribute('r');
                    $type = $reader->getAttribute('t') ?? '';
                    $style = $reader->getAttribute('s');
                    $col = $ref !== null ? self::colIndex($ref) : count($rowCells);
                    $value = $this->readCellValue($reader, $type, $style);
                    if ($value !== null && $value !== '') {
                        $rowCells[$col] = $value;
                    }
                    continue;
                }
                if ($reader->nodeType === \XMLReader::END_ELEMENT && $reader->localName === 'row') {
                    $inRow = false;
                    $seen++;
                    if ($seen > $skip) {
                        ksort($rowCells);
                        $yielded++;
                        yield $rowCells;
                        if ($yielded >= $limit) {
                            return;
                        }
                    }
                    $rowCells = [];
                }
            }
        } finally {
            $reader->close();
        }
    }

    /* ------------------------------------------------------------------ */

    private function readCellValue(\XMLReader $reader, string $type, ?string $style): ?string
    {
        $isEmpty = $reader->isEmptyElement;
        $text = null;

        if ($type === 'inlineStr') {
            // <is><t>…</t></is> یا چند اجرای rich text
            if (!$isEmpty) {
                $depth = $reader->depth;
                $inner = '';
                while ($reader->read()) {
                    if ($reader->nodeType === \XMLReader::END_ELEMENT && $reader->depth === $depth && $reader->localName === 'c') {
                        break;
                    }
                    if ($reader->nodeType === \XMLReader::ELEMENT && $reader->localName === 't') {
                        $inner .= $reader->readString();
                    }
                }
                $text = $inner;
            }
        } elseif (!$isEmpty) {
            // <v>value</v> — ممکن است <f> هم قبلش باشد
            $depth = $reader->depth;
            $v = null;
            while ($reader->read()) {
                if ($reader->nodeType === \XMLReader::END_ELEMENT && $reader->depth === $depth && $reader->localName === 'c') {
                    break;
                }
                if ($reader->nodeType === \XMLReader::ELEMENT && $reader->localName === 'v') {
                    $v = $reader->readString();
                    break;
                }
            }
            if ($v === null) {
                return null;
            }
            if ($type === 's') {
                $idx = (int)$v;
                $text = $this->shared[$idx] ?? '';
            } elseif ($type === 'b') {
                $text = $v === '1' ? '1' : '0';
            } elseif ($type === 'str' || $type === 'e') {
                $text = $v;
            } else {
                // عدد — اگر استایل تاریخ باشد، تبدیل
                if ($style !== null && ($this->dateStyles[(int)$style] ?? false) && is_numeric($v)) {
                    $text = self::excelSerialToString((float)$v);
                } else {
                    $text = self::normalizeNumber($v);
                }
            }
        }

        return $text;
    }

    private function resolveSheetPath(): string
    {
        // اولین شیت از workbook.xml + روابط
        $wb = $this->zip->getFromName('xl/workbook.xml');
        $rels = $this->zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($wb !== false && $rels !== false) {
            $wbXml = simplexml_load_string($wb);
            $relXml = simplexml_load_string($rels);
            if ($wbXml !== false && $relXml !== false) {
                $relMap = [];
                foreach ($relXml->Relationship as $rel) {
                    $relMap[(string)$rel['Id']] = (string)$rel['Target'];
                }
                $ns = $wbXml->getNamespaces(true)['r'] ?? 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
                foreach ($wbXml->sheets->sheet as $sheet) {
                    $id = (string)$sheet->attributes($ns)->id;
                    $target = $relMap[$id] ?? '';
                    if ($target !== '') {
                        $target = ltrim($target, '/');
                        return str_starts_with($target, 'xl/') ? $target : 'xl/' . $target;
                    }
                }
            }
        }
        return 'xl/worksheets/sheet1.xml';
    }

    private function loadSharedStrings(): void
    {
        $raw = $this->zip->getFromName('xl/sharedStrings.xml');
        if ($raw === false) {
            return;
        }
        // XMLReader روی فایل موقت (zip stream با libxml قابل اتکا نیست)
        $tmp = $this->tempFile('sss');
        file_put_contents($tmp, $raw);
        $reader = new \XMLReader();
        if (!$reader->open($tmp, null, LIBXML_NONET | LIBXML_COMPACT)) {
            @unlink($tmp);
            return;
        }
        $count = 0;
        while ($reader->read()) {
            if ($reader->nodeType === \XMLReader::ELEMENT && $reader->localName === 'si') {
                if (++$count > self::SHARED_STRINGS_CAP) {
                    $reader->close();
                    @unlink($tmp);
                    throw new RuntimeException('جدول رشته‌های مشترک فایل بزرگ‌تر از سقف ایمنی است.');
                }
                $depth = $reader->depth;
                $text = '';
                if (!$reader->isEmptyElement) {
                    while ($reader->read()) {
                        if ($reader->nodeType === \XMLReader::END_ELEMENT && $reader->depth === $depth && $reader->localName === 'si') {
                            break;
                        }
                        if ($reader->nodeType === \XMLReader::ELEMENT && $reader->localName === 't') {
                            $text .= $reader->readString();
                        }
                    }
                }
                $this->shared[] = $text;
            }
        }
        $reader->close();
        @unlink($tmp);
    }

    private function loadDateStyles(): void
    {
        $raw = $this->zip->getFromName('xl/styles.xml');
        if ($raw === false) {
            return;
        }
        $sx = @simplexml_load_string($raw);
        if ($sx === false) {
            return;
        }
        // کدهای فرمت سفارشی
        $custom = [];
        if (isset($sx->numFmts->numFmt)) {
            foreach ($sx->numFmts->numFmt as $fmt) {
                $custom[(int)$fmt['numFmtId']] = (string)$fmt['formatCode'];
            }
        }
        $builtinDate = [14, 15, 16, 17, 18, 19, 20, 21, 22, 27, 30, 36, 45, 46, 47, 50, 57];
        $cellXfs = $sx->cellXfs->xf ?? null;
        if ($cellXfs === null) {
            return;
        }
        $i = 0;
        foreach ($cellXfs as $xf) {
            $id = (int)$xf['numFmtId'];
            $isDate = in_array($id, $builtinDate, true);
            if (!$isDate && isset($custom[$id])) {
                $code = strtolower($custom[$id]);
                // حذف متن‌های داخل "[]" و '\'
                $code = preg_replace('/"[^"]*"|\[[^\]]*\]|\\\\./', '', $code) ?? $code;
                $isDate = (bool)preg_match('/[dmy]/', $code);
            }
            $this->dateStyles[$i] = $isDate;
            $i++;
        }
    }

    private function materializeSheet(): string
    {
        if ($this->tmpSheet !== '') {
            return $this->tmpSheet;
        }
        $tmp = $this->tempFile('sheet');
        $stream = $this->zip->getStream($this->sheetXml);
        if ($stream === false) {
            throw new RuntimeException('شیت اصلی در فایل پیدا نشد: ' . $this->sheetXml);
        }
        $out = fopen($tmp, 'wb');
        stream_copy_to_stream($stream, $out);
        fclose($out);
        fclose($stream);
        $this->tmpSheet = $tmp;
        return $tmp;
    }

    private function tempFile(string $kind): string
    {
        $dir = sys_get_temp_dir() . '/mr-import';
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
        return $dir . '/' . $kind . '-' . bin2hex(random_bytes(8)) . '.xml';
    }

    /** B2 → 1 */
    public static function colIndex(string $cellRef): int
    {
        $letters = rtrim($cellRef, '0123456789');
        $n = 0;
        foreach (str_split($letters) as $ch) {
            $n = $n * 26 + (ord(strtoupper($ch)) - 64);
        }
        return max(0, $n - 1);
    }

    public static function excelSerialToString(float $serial): string
    {
        // پایه: 1899-12-30
        $days = (int)floor($serial);
        $frac = $serial - $days;
        $secs = (int)round($frac * 86400);
        $ts = (new \DateTimeImmutable('1899-12-30 00:00:00'))
            ->modify(sprintf('+%d days', $days))
            ->modify(sprintf('+%d seconds', $secs));
        return $ts->format('Y-m-d H:i:s');
    }

    private static function normalizeNumber(string $v): string
    {
        // حذف جداکننده‌های هزارگان و فاصله‌های شکسته
        $v = str_replace(["\u{00A0}", "\u{200C}", ' ', ',', '٬', '،'], '', $v);
        if (preg_match('/^-?\d+(\.\d+)?$/', $v)) {
            // اعداد صحیح بلند (مثل کد ملی/موبایل) حفظ شوند
            return $v;
        }
        return $v;
    }
}
