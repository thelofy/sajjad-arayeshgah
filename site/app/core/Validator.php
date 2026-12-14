<?php
declare(strict_types=1);

/**
 * Minimal validator. Rules: required, mobile, email, int, min:n, max:n, in:a,b, date (Y-m-d), jdate (1403/01/01), postal
 */
final class Validator
{
    public array $errors = [];
    public array $data = [];

    private const LABELS_DEFAULT = [];

    public function __construct(private array $input, private array $rules, private array $labels = [])
    {
        $this->run();
    }

    public static function make(array $input, array $rules, array $labels = []): self
    {
        return new self($input, $rules, $labels);
    }

    private function run(): void
    {
        foreach ($this->rules as $field => $ruleStr) {
            $v = $this->input[$field] ?? null;
            if (is_string($v)) $v = trim($v);
            $label = $this->labels[$field] ?? $field;
            $rules = is_array($ruleStr) ? $ruleStr : explode('|', $ruleStr);
            $required = in_array('required', $rules, true);
            if (($v === null || $v === '' || $v === []) && !$required) {
                $this->data[$field] = null;
                continue;
            }
            foreach ($rules as $r) {
                [$name, $arg] = array_pad(explode(':', $r, 2), 2, null);
                $err = null;
                switch ($name) {
                    case 'required':
                        if ($v === null || $v === '' || $v === []) $err = "$label را وارد کنید.";
                        break;
                    case 'mobile':
                        $n = normalize_mobile((string)$v);
                        if (!$n) $err = "$label معتبر نیست (مثل ۰۹۱۲۱۲۳۴۵۶۷).";
                        else $v = $n;
                        break;
                    case 'email':
                        if (!filter_var($v, FILTER_VALIDATE_EMAIL)) $err = "$label معتبر نیست.";
                        break;
                    case 'int':
                        $v = en_digits((string)$v);
                        if (!preg_match('/^-?\d+$/', $v)) $err = "$label باید عدد باشد.";
                        else $v = (int)$v;
                        break;
                    case 'min':
                        if (is_int($v) ? $v < (int)$arg : mb_strlen((string)$v) < (int)$arg) $err = is_int($v) ? "$label حداقل " . fa_digits($arg) . ' است.' : "$label حداقل " . fa_digits($arg) . ' نویسه باشد.';
                        break;
                    case 'max':
                        if (is_int($v) ? $v > (int)$arg : mb_strlen((string)$v) > (int)$arg) $err = is_int($v) ? "$label حداکثر " . fa_digits($arg) . ' است.' : "$label حداکثر " . fa_digits($arg) . ' نویسه باشد.';
                        break;
                    case 'in':
                        if (!in_array((string)$v, explode(',', (string)$arg), true)) $err = "$label معتبر نیست.";
                        break;
                    case 'date':
                        $d = DateTime::createFromFormat('Y-m-d', (string)$v);
                        if (!$d || $d->format('Y-m-d') !== $v) $err = "$label معتبر نیست.";
                        break;
                    case 'jdate':
                        $g = Jalali::parse((string)$v);
                        if (!$g) $err = "$label معتبر نیست (مثل ۱۴۰۳/۰۵/۲۰).";
                        else $v = $g;
                        break;
                    case 'postal':
                        $v = en_digits((string)$v);
                        if (!preg_match('/^\d{10}$/', $v)) $err = "$label باید ۱۰ رقم باشد.";
                        break;
                    case 'time':
                        $v = en_digits((string)$v);
                        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v)) $err = "$label معتبر نیست (مثل ۰۹:۳۰).";
                        break;
                }
                if ($err) { $this->errors[$field] = $err; break; }
            }
            $this->data[$field] = $v;
        }
    }

    public function fails(): bool
    {
        return (bool)$this->errors;
    }

    public function first(): string
    {
        return (string)(array_values($this->errors)[0] ?? '');
    }
}
