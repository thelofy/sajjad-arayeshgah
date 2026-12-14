<?php
declare(strict_types=1);

/**
 * Zarinpal REST v4. Amounts are sent in Toman (currency IRT).
 * Docs: https://www.zarinpal.com/docs/paymentGateway/
 */
final class Zarinpal
{
    private string $merchant;
    private bool $sandbox;

    public function __construct()
    {
        $this->merchant = trim((string)Settings::get('zarinpal_merchant'));
        // Sandbox "payments" succeed without real money, so they only work on a development install (debug on).
        $this->sandbox = Settings::bool('zarinpal_sandbox') && config('app.debug') === true;
        if ($this->sandbox && $this->merchant === '') {
            // Any 36-char UUID works in sandbox.
            $this->merchant = '00000000-0000-0000-0000-000000000000';
        }
    }

    private function host(): string
    {
        return $this->sandbox ? 'https://sandbox.zarinpal.com' : 'https://payment.zarinpal.com';
    }

    /** Local testing only: debug mode on and no merchant set. Never active on a real install (debug is off). */
    public function mock(): bool
    {
        return config('app.debug') === true && !$this->sandbox && $this->merchant === '';
    }

    /** 'live', 'sandbox', 'mock', 'blocked' (sandbox switched on for a live site) or 'missing'. */
    public function state(): string
    {
        if ($this->mock()) return 'mock';
        if ($this->sandbox) return 'sandbox';
        if (Settings::bool('zarinpal_sandbox')) return 'blocked';
        return preg_match('/^[0-9a-f\-]{36}$/i', $this->merchant) === 1 ? 'live' : 'missing';
    }

    public function configured(): bool
    {
        return $this->mock() || $this->sandbox || preg_match('/^[0-9a-f\-]{36}$/i', $this->merchant) === 1;
    }

    /** @return array{ok:bool, authority?:string, url?:string, error?:string} */
    public function request(int $amount, string $callback, string $description, ?string $mobile = null): array
    {
        $payload = [
            'merchant_id' => $this->merchant,
            'amount' => $amount,
            'currency' => 'IRT',
            'callback_url' => $callback,
            'description' => mb_substr($description, 0, 250),
        ];
        if ($this->mock()) {
            $auth = 'MOCK' . bin2hex(random_bytes(16));
            parse_str((string)parse_url($callback, PHP_URL_QUERY), $q);
            return ['ok' => true, 'authority' => $auth, 'url' => url('payment/mock', ['pid' => (int)($q['pid'] ?? 0), 'Authority' => $auth, 'amount' => $amount])];
        }
        if ($mobile) $payload['metadata'] = ['mobile' => $mobile];
        $r = Http::postJson($this->host() . '/pg/v4/payment/request.json', $payload);
        $code = $r['json']['data']['code'] ?? null;
        if ((int)$code === 100 && !empty($r['json']['data']['authority'])) {
            $auth = (string)$r['json']['data']['authority'];
            return ['ok' => true, 'authority' => $auth, 'url' => $this->host() . '/pg/StartPay/' . rawurlencode($auth)];
        }
        $err = $r['json']['errors']['message'] ?? $r['error'] ?: ('HTTP ' . $r['status']);
        Logger::error('Zarinpal request failed: ' . $r['body'] . ' ' . $r['error']);
        return ['ok' => false, 'error' => self::message((int)($r['json']['errors']['code'] ?? 0), (string)$err)];
    }

    /** @return array{ok:bool, ref_id?:string, card_pan?:string, already?:bool, error?:string} */
    public function verify(string $authority, int $amount): array
    {
        if ($this->mock() && str_starts_with($authority, 'MOCK')) {
            return ['ok' => true, 'already' => false, 'ref_id' => (string)random_int(100000000, 999999999), 'card_pan' => '6037**********1234'];
        }
        $r = Http::postJson($this->host() . '/pg/v4/payment/verify.json', [
            'merchant_id' => $this->merchant,
            'amount' => $amount,
            'authority' => $authority,
        ]);
        $code = (int)($r['json']['data']['code'] ?? 0);
        if ($code === 100 || $code === 101) {
            return [
                'ok' => true,
                'already' => $code === 101,
                'ref_id' => (string)($r['json']['data']['ref_id'] ?? ''),
                'card_pan' => (string)($r['json']['data']['card_pan'] ?? ''),
            ];
        }
        $ecode = (int)($r['json']['errors']['code'] ?? 0);
        Logger::error('Zarinpal verify failed: ' . $r['body'] . ' ' . $r['error']);
        return ['ok' => false, 'error' => self::message($ecode, (string)($r['json']['errors']['message'] ?? $r['error']))];
    }

    public static function message(int $code, string $fallback = ''): string
    {
        return [
            -9 => 'اطلاعات ارسالی به درگاه نامعتبر است.',
            -10 => 'آی‌پی یا مرچنت کد درگاه نامعتبر است.',
            -11 => 'مرچنت کد فعال نیست.',
            -12 => 'تلاش بیش از حد، کمی بعد دوباره امتحان کنید.',
            -15 => 'درگاه پرداخت به حالت تعلیق درآمده است.',
            -50 => 'مبلغ پرداخت شده با مبلغ سفارش یکسان نیست.',
            -51 => 'پرداخت ناموفق بود.',
            -54 => 'اطلاعات پرداخت نامعتبر است.',
        ][$code] ?? ($fallback !== '' ? 'خطای درگاه: ' . $fallback : 'ارتباط با درگاه پرداخت برقرار نشد.');
    }
}
