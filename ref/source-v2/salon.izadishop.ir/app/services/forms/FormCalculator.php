<?php
declare(strict_types=1);

namespace App\Services\Forms;

/**
 * Server-side computation for form fields.
 *
 * Two jobs:
 *  1. `computed` fields — evaluate their formula from sibling field values.
 *     The classic case is the pricing panel (بند ۲۰):
 *         final_price = base_price + extra_price - discount
 *     The browser shows the number live, but the stored value is ALWAYS the
 *     one produced here. A client-sent "final_price" is discarded, because a
 *     price the user can edit in devtools is not a price.
 *  2. Weighted scoring — for evaluation forms (بند ۱۶), turning the individual
 *     `score` fields and their weights into one normalised 0..100 result that
 *     the KPI/ranking chain consumes without anyone retyping it.
 *
 * The formula evaluator is deliberately a tiny arithmetic parser, NOT eval():
 * form definitions are editable by admins, and eval() on admin-supplied text
 * is remote code execution waiting to happen.
 */
final class FormCalculator
{
    /**
     * Fill in every computed field. Dependencies are resolved by re-running
     * the pass until nothing changes (a computed field may reference another),
     * capped so a circular formula terminates instead of hanging.
     *
     * @param array<int,array<string,mixed>> $schema
     * @param array<string,mixed>            $values
     * @return array<string,mixed>
     */
    public static function apply(array $schema, array $values): array
    {
        $computed = array_values(array_filter(
            $schema,
            static fn (array $f) => ($f['type'] ?? '') === 'computed' && !empty($f['formula'])
        ));
        if ($computed === []) {
            return $values;
        }

        $maxPasses = max(1, count($computed));
        for ($pass = 0; $pass < $maxPasses; $pass++) {
            $changed = false;
            foreach ($computed as $field) {
                $key = (string)$field['key'];
                $new = self::evaluate((string)$field['formula'], $values);
                if (($values[$key] ?? null) !== $new) {
                    $values[$key] = $new;
                    $changed = true;
                }
            }
            if (!$changed) {
                break;
            }
        }
        return $values;
    }

    /**
     * Weighted score summary for evaluation forms.
     *
     * Only `score` fields with a positive weight take part. The result is
     * normalised against each field's own max, so mixing a 0–5 field with a
     * 0–100 field still produces a meaningful total.
     *
     * @param array<int,array<string,mixed>> $schema
     * @param array<string,mixed>            $values
     * @return array{
     *   has_score:bool, total_weight:float, weighted_score:float,
     *   max_score:float, percent:float, items:array<int,array<string,mixed>>
     * }
     */
    public static function summary(array $schema, array $values): array
    {
        $items       = [];
        $totalWeight = 0.0;
        $weighted    = 0.0;

        foreach ($schema as $field) {
            if (($field['type'] ?? '') !== 'score') {
                continue;
            }
            $weight = (float)($field['weight'] ?? 0);
            if ($weight <= 0) {
                continue;
            }
            $key   = (string)$field['key'];
            $max   = (float)($field['max'] ?? 100);
            $min   = (float)($field['min'] ?? 0);
            $value = is_numeric($values[$key] ?? null) ? (float)$values[$key] : null;

            $span  = $max - $min;
            $ratio = ($value === null || $span <= 0) ? 0.0 : max(0.0, min(1.0, ($value - $min) / $span));

            $items[] = [
                'key'      => $key,
                'label'    => (string)($field['label'] ?? $key),
                'value'    => $value,
                'min'      => $min,
                'max'      => $max,
                'weight'   => $weight,
                'ratio'    => round($ratio, 4),
                'earned'   => round($ratio * $weight, 2),
                'answered' => $value !== null,
            ];

            $totalWeight += $weight;
            $weighted    += $ratio * $weight;
        }

        return [
            'has_score'      => $items !== [],
            'total_weight'   => round($totalWeight, 2),
            'weighted_score' => round($weighted, 2),
            'max_score'      => round($totalWeight, 2),
            'percent'        => $totalWeight > 0 ? round(($weighted / $totalWeight) * 100, 2) : 0.0,
            'items'          => $items,
        ];
    }

    /**
     * Evaluate a formula over the submitted values.
     *
     * Supported: field keys, decimal literals, + - * / and parentheses.
     * Anything else yields null rather than guessing — a wrong number in a
     * contract is worse than a visible blank.
     *
     * @param array<string,mixed> $values
     */
    public static function evaluate(string $formula, array $values): ?float
    {
        // Substitute identifiers with their numeric value (missing → 0).
        $expr = preg_replace_callback(
            '/[A-Za-z_][A-Za-z0-9_]*/',
            static function (array $m) use ($values): string {
                $v = $values[$m[0]] ?? 0;
                if (is_bool($v)) {
                    return $v ? '1' : '0';
                }
                return is_numeric($v) ? (string)(float)$v : '0';
            },
            $formula
        ) ?? '';

        if ($expr === '' || preg_match('#^[0-9+\-*/(). ]+$#', $expr) !== 1) {
            return null; // contains something we refuse to interpret
        }

        // After substitution a call like phpinfo() collapses to "0()" — a shape
        // that would otherwise evaluate to 0 and look like a legitimate answer.
        // Empty parentheses, or a value sitting directly against a parenthesis,
        // mean the source text was not arithmetic. Refuse it.
        $compact = str_replace(' ', '', $expr);
        if (str_contains($compact, '()')
            || preg_match('/[0-9)]\(/', $compact) === 1
            || preg_match('/\)[0-9]/', $compact) === 1) {
            return null;
        }

        try {
            $tokens = self::tokenise($expr);
            $rpn    = self::toRpn($tokens);
            $result = self::evalRpn($rpn);
        } catch (\Throwable) {
            return null;
        }

        return is_finite($result) ? round($result, 4) : null;
    }

    /* ------------------------------------------------- shunting-yard parser */

    /** @return array<int,string> */
    private static function tokenise(string $expr): array
    {
        preg_match_all('/\d+(?:\.\d+)?|[+\-*\/()]/', $expr, $m);
        return $m[0];
    }

    /**
     * @param  array<int,string> $tokens
     * @return array<int,string>
     */
    private static function toRpn(array $tokens): array
    {
        $prec   = ['+' => 1, '-' => 1, '*' => 2, '/' => 2];
        $out    = [];
        $stack  = [];
        $prev   = null;

        foreach ($tokens as $t) {
            if (is_numeric($t)) {
                $out[] = $t;
            } elseif ($t === '(') {
                $stack[] = $t;
            } elseif ($t === ')') {
                while ($stack !== [] && end($stack) !== '(') {
                    $out[] = array_pop($stack);
                }
                if ($stack === []) {
                    throw new \RuntimeException('unbalanced');
                }
                array_pop($stack);
            } else {
                // Unary minus: "-5" or "(-5)" → treat as 0 - 5.
                if ($t === '-' && ($prev === null || $prev === '(' || isset($prec[$prev]))) {
                    $out[] = '0';
                }
                while ($stack !== [] && end($stack) !== '(' && $prec[end($stack)] >= $prec[$t]) {
                    $out[] = array_pop($stack);
                }
                $stack[] = $t;
            }
            $prev = $t;
        }
        while ($stack !== []) {
            $op = array_pop($stack);
            if ($op === '(') {
                throw new \RuntimeException('unbalanced');
            }
            $out[] = $op;
        }
        return $out;
    }

    /** @param array<int,string> $rpn */
    private static function evalRpn(array $rpn): float
    {
        $stack = [];
        foreach ($rpn as $t) {
            if (is_numeric($t)) {
                $stack[] = (float)$t;
                continue;
            }
            $b = array_pop($stack);
            $a = array_pop($stack);
            if ($a === null || $b === null) {
                throw new \RuntimeException('malformed');
            }
            $stack[] = match ($t) {
                '+' => $a + $b,
                '-' => $a - $b,
                '*' => $a * $b,
                '/' => $b == 0.0 ? throw new \RuntimeException('div0') : $a / $b,
                default => throw new \RuntimeException('op'),
            };
        }
        if (count($stack) !== 1) {
            throw new \RuntimeException('malformed');
        }
        return (float)$stack[0];
    }
}
