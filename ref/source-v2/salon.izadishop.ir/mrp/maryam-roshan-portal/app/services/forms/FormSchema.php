<?php
declare(strict_types=1);

namespace App\Services\Forms;

use App\Core\Exceptions\ValidationException;

/**
 * The field-type vocabulary a form version's schema_json may use, plus the
 * validation of submitted data against that schema.
 *
 * Kept separate from FormService on purpose: this class is pure — no database,
 * no session — so the whole validation surface is unit-testable without a
 * server, which is exactly what the financial/contract forms need.
 *
 * A schema is a list of field definitions:
 *   {
 *     "key":      "base_price",            // ماشینی، یکتا در فرم
 *     "label":    "قیمت پایه",
 *     "type":     "money",
 *     "required": true,
 *     "section":  "قیمت‌گذاری",            // عنوان گروه در Workspace
 *     "width":    "half",                  // full | half | third
 *     "help":     "بدون احتساب تخفیف",
 *     "options":  [{"value":"a","label":"الف"}],   // select/radio/checkboxes
 *     "min": 0, "max": 100,
 *     "weight":  20,                       // برای فیلدهای امتیازی (KPI)
 *     "formula": "base_price + extra - discount"   // فقط محاسباتی
 *   }
 */
final class FormSchema
{
    /** Every supported field type and how it is coerced/validated. */
    public const TYPES = [
        'text'      => 'متن کوتاه',
        'textarea'  => 'متن بلند',
        'number'    => 'عدد',
        'money'     => 'مبلغ (تومان)',
        'percent'   => 'درصد',
        'score'     => 'امتیاز',
        'date'      => 'تاریخ',
        'time'      => 'ساعت',
        'select'    => 'انتخاب از فهرست',
        'radio'     => 'انتخاب تکی',
        'checkbox'  => 'بله / خیر',
        'checklist' => 'انتخاب چندتایی',
        'staff'     => 'انتخاب پرسنل',
        'customer'  => 'انتخاب مشتری',
        'service'   => 'انتخاب خدمت',
        'file'      => 'پیوست',
        'signature' => 'امضا',
        'computed'  => 'محاسبه‌شده',
        'heading'   => 'عنوان بخش (بدون داده)',
    ];

    /** Types that never hold user data — skipped by validation and storage. */
    public const DISPLAY_ONLY = ['heading'];

    /** Types the server computes; a client-sent value is ignored, never trusted. */
    public const SERVER_COMPUTED = ['computed'];

    /**
     * Normalise and sanity-check a schema definition coming from the form designer.
     *
     * @param  array<int,array<string,mixed>> $fields
     * @return array<int,array<string,mixed>>
     * @throws ValidationException
     */
    public static function normalise(array $fields): array
    {
        if ($fields === []) {
            throw new ValidationException(['fields' => 'فرم باید حداقل یک فیلد داشته باشد.']);
        }

        $out  = [];
        $seen = [];
        foreach ($fields as $i => $f) {
            $pos  = $i + 1;
            $key  = self::slugKey((string)($f['key'] ?? ''));
            $type = (string)($f['type'] ?? 'text');

            if (!isset(self::TYPES[$type])) {
                throw new ValidationException(['fields' => "نوع فیلد «{$type}» در ردیف {$pos} پشتیبانی نمی‌شود."]);
            }
            if ($key === '') {
                throw new ValidationException(['fields' => "شناسه فیلد ردیف {$pos} خالی است."]);
            }
            if (isset($seen[$key])) {
                throw new ValidationException(['fields' => "شناسه فیلد «{$key}» تکراری است."]);
            }
            $seen[$key] = true;

            $label = trim((string)($f['label'] ?? ''));
            if ($label === '' && !in_array($type, self::DISPLAY_ONLY, true)) {
                throw new ValidationException(['fields' => "برچسب فیلد ردیف {$pos} الزامی است."]);
            }

            $field = [
                'key'      => $key,
                'label'    => $label,
                'type'     => $type,
                'required' => !empty($f['required']) && !in_array($type, self::DISPLAY_ONLY, true),
                'section'  => trim((string)($f['section'] ?? '')),
                'width'    => in_array($f['width'] ?? 'full', ['full', 'half', 'third'], true)
                    ? (string)($f['width'] ?? 'full') : 'full',
                'help'     => trim((string)($f['help'] ?? '')),
            ];

            if (isset($f['min']) && $f['min'] !== '') { $field['min'] = (float)$f['min']; }
            if (isset($f['max']) && $f['max'] !== '') { $field['max'] = (float)$f['max']; }
            if (isset($f['weight']) && $f['weight'] !== '') { $field['weight'] = (float)$f['weight']; }
            if (!empty($f['formula'])) { $field['formula'] = trim((string)$f['formula']); }

            if (in_array($type, ['select', 'radio', 'checklist'], true)) {
                $field['options'] = self::normaliseOptions($f['options'] ?? [], $pos);
            }
            if (isset($field['min'], $field['max']) && $field['min'] > $field['max']) {
                throw new ValidationException(['fields' => "در فیلد «{$label}» حداقل از حداکثر بزرگ‌تر است."]);
            }

            $out[] = $field;
        }
        return $out;
    }

    /**
     * Validate submitted values against a schema.
     *
     * @param  array<int,array<string,mixed>> $schema
     * @param  array<string,mixed>            $input
     * @param  bool  $draft  drafts skip "required" so a half-filled form saves
     * @return array<string,mixed> clean values, keyed by field key
     * @throws ValidationException with one Persian message per offending field
     */
    public static function validate(array $schema, array $input, bool $draft = false): array
    {
        $clean  = [];
        $errors = [];

        foreach ($schema as $field) {
            $key   = (string)$field['key'];
            $type  = (string)$field['type'];
            $label = (string)($field['label'] ?? $key);

            if (in_array($type, self::DISPLAY_ONLY, true) || in_array($type, self::SERVER_COMPUTED, true)) {
                continue; // no user data / computed later by FormCalculator
            }

            $raw   = $input[$key] ?? null;
            $empty = $raw === null || $raw === '' || (is_array($raw) && $raw === []);

            if ($empty) {
                if (!$draft && !empty($field['required'])) {
                    $errors[$key] = "«{$label}» الزامی است.";
                    continue;
                }
                $clean[$key] = $type === 'checklist' ? [] : null;
                continue;
            }

            try {
                $clean[$key] = self::castValue($type, $raw, $field, $label);
            } catch (\InvalidArgumentException $e) {
                $errors[$key] = $e->getMessage();
            }
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }
        return $clean;
    }

    /**
     * @throws \InvalidArgumentException with a user-facing Persian message
     */
    private static function castValue(string $type, mixed $raw, array $field, string $label): mixed
    {
        // Persian/Arabic digits arrive from Persian keyboards constantly.
        $scalar = is_scalar($raw) ? self::toLatinDigits(trim((string)$raw)) : $raw;

        switch ($type) {
            case 'number':
            case 'money':
            case 'percent':
            case 'score':
                if (!is_numeric($scalar)) {
                    throw new \InvalidArgumentException("«{$label}» باید عدد باشد.");
                }
                $n = (float)$scalar;
                if (isset($field['min']) && $n < (float)$field['min']) {
                    throw new \InvalidArgumentException("«{$label}» نباید کمتر از " . self::num($field['min']) . ' باشد.');
                }
                if (isset($field['max']) && $n > (float)$field['max']) {
                    throw new \InvalidArgumentException("«{$label}» نباید بیشتر از " . self::num($field['max']) . ' باشد.');
                }
                if ($type === 'percent' && ($n < 0 || $n > 100)) {
                    throw new \InvalidArgumentException("«{$label}» باید بین ۰ تا ۱۰۰ باشد.");
                }
                if ($type === 'money' && $n < 0) {
                    throw new \InvalidArgumentException("«{$label}» نمی‌تواند منفی باشد.");
                }
                return $n;

            case 'date':
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$scalar)) {
                    throw new \InvalidArgumentException("«{$label}» تاریخ معتبری نیست.");
                }
                return (string)$scalar;

            case 'time':
                if (!preg_match('/^\d{1,2}:\d{2}$/', (string)$scalar)) {
                    throw new \InvalidArgumentException("«{$label}» ساعت معتبری نیست.");
                }
                return (string)$scalar;

            case 'checkbox':
                return in_array((string)$scalar, ['1', 'true', 'on', 'yes'], true);

            case 'select':
            case 'radio':
                $allowed = array_column($field['options'] ?? [], 'value');
                if (!in_array((string)$scalar, $allowed, true)) {
                    throw new \InvalidArgumentException("مقدار انتخاب‌شده برای «{$label}» معتبر نیست.");
                }
                return (string)$scalar;

            case 'checklist':
                $allowed = array_column($field['options'] ?? [], 'value');
                $vals    = array_values(array_unique(array_map('strval', (array)$raw)));
                foreach ($vals as $v) {
                    if (!in_array($v, $allowed, true)) {
                        throw new \InvalidArgumentException("یکی از گزینه‌های «{$label}» معتبر نیست.");
                    }
                }
                return $vals;

            case 'staff':
            case 'customer':
            case 'service':
                if (!ctype_digit((string)$scalar) || (int)$scalar < 1) {
                    throw new \InvalidArgumentException("انتخاب «{$label}» معتبر نیست.");
                }
                return (int)$scalar;

            case 'textarea':
                $s = (string)$raw;
                if (mb_strlen($s) > 5000) {
                    throw new \InvalidArgumentException("«{$label}» بیش از حد طولانی است (حداکثر ۵۰۰۰ نویسه).");
                }
                return $s;

            case 'file':
            case 'signature':
                return (string)$scalar; // stored path, produced by UploadService

            default: // text
                $s = (string)$raw;
                if (mb_strlen($s) > 500) {
                    throw new \InvalidArgumentException("«{$label}» بیش از حد طولانی است (حداکثر ۵۰۰ نویسه).");
                }
                return $s;
        }
    }

    /** @return array<int,array{value:string,label:string}> */
    private static function normaliseOptions(mixed $options, int $pos): array
    {
        $out = [];
        foreach ((array)$options as $opt) {
            if (is_string($opt)) {
                $opt = ['value' => $opt, 'label' => $opt];
            }
            $value = trim((string)($opt['value'] ?? ''));
            $label = trim((string)($opt['label'] ?? $value));
            if ($value === '') {
                continue;
            }
            $out[] = ['value' => $value, 'label' => $label];
        }
        if ($out === []) {
            throw new ValidationException(['fields' => "فیلد ردیف {$pos} باید حداقل یک گزینه داشته باشد."]);
        }
        return $out;
    }

    public static function slugKey(string $raw): string
    {
        $k = strtolower(trim($raw));
        $k = preg_replace('/[^a-z0-9_]+/', '_', $k) ?? '';
        return trim($k, '_');
    }

    private static function toLatinDigits(string $s): string
    {
        return strtr($s, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            ',' => '', '،' => '',
        ]);
    }

    private static function num(float|int $n): string
    {
        return rtrim(rtrim(number_format((float)$n, 2, '.', ''), '0'), '.');
    }

    /** Group fields by their section for the Workspace renderer. */
    public static function sections(array $schema): array
    {
        $groups = [];
        foreach ($schema as $f) {
            $groups[(string)($f['section'] ?? '')][] = $f;
        }
        return $groups;
    }
}
