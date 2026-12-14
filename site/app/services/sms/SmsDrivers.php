<?php
declare(strict_types=1);

require_once __DIR__ . '/SmsDriver.php';

/** Development driver: writes messages to the log only. */
final class LogSmsDriver implements SmsDriver
{
    public function send(string $mobile, string $text): array
    {
        Logger::info("SMS to $mobile: $text");
        return ['ok' => true, 'response' => 'logged'];
    }

    public function sendPattern(string $mobile, string $patternCode, array $vars): array
    {
        Logger::info("SMS pattern $patternCode to $mobile: " . json_encode($vars, JSON_UNESCAPED_UNICODE));
        return ['ok' => true, 'response' => 'logged'];
    }

    public function credit(): array
    {
        return ['ok' => true, 'response' => 'حالت آزمایشی: پیامک‌ها فقط در لاگ ثبت می‌شوند.'];
    }
}

/** Kavenegar — https://kavenegar.com/rest.html */
final class KavenegarDriver implements SmsDriver
{
    public function __construct(private string $apiKey, private string $sender) {}

    private function base(): string
    {
        return 'https://api.kavenegar.com/v1/' . rawurlencode($this->apiKey);
    }

    public function send(string $mobile, string $text): array
    {
        $r = Http::request('POST', $this->base() . '/sms/send.json', ['receptor' => $mobile, 'sender' => $this->sender, 'message' => $text], [], false);
        $ok = ($r['json']['return']['status'] ?? 0) == 200;
        return ['ok' => $ok, 'response' => mb_substr($r['body'] ?: $r['error'], 0, 400)];
    }

    public function sendPattern(string $mobile, string $patternCode, array $vars): array
    {
        $vals = array_values($vars);
        $q = ['receptor' => $mobile, 'template' => $patternCode];
        // Kavenegar lookup supports token, token2, token3, token10, token20 (no spaces in token..token3).
        $keys = ['token', 'token2', 'token3', 'token10', 'token20'];
        foreach ($vals as $i => $v) {
            if (!isset($keys[$i])) break;
            $q[$keys[$i]] = $i < 3 ? str_replace(' ', '‌', (string)$v) : (string)$v;
        }
        $r = Http::request('POST', $this->base() . '/verify/lookup.json', $q, [], false);
        $ok = ($r['json']['return']['status'] ?? 0) == 200;
        return ['ok' => $ok, 'response' => mb_substr($r['body'] ?: $r['error'], 0, 400)];
    }

    public function credit(): array
    {
        $r = Http::request('GET', $this->base() . '/account/info.json');
        $ok = ($r['json']['return']['status'] ?? 0) == 200;
        $c = $r['json']['entries']['remaincredit'] ?? null;
        return ['ok' => $ok, 'response' => $ok ? 'اعتبار: ' . money((int)($c / 10)) : mb_substr($r['body'] ?: $r['error'], 0, 300)];
    }
}

/** IPPanel / FarazSMS (REST v1 on api2.ippanel.com) */
final class IppanelDriver implements SmsDriver
{
    private string $base = 'https://api2.ippanel.com/api/v1';

    public function __construct(private string $apiKey, private string $sender) {}

    private function headers(): array
    {
        return ['apikey: ' . $this->apiKey];
    }

    public function send(string $mobile, string $text): array
    {
        $r = Http::postJson($this->base . '/sms/send/webservice/single', [
            'recipient' => [$mobile], 'sender' => $this->sender, 'message' => $text,
        ], $this->headers());
        $ok = ($r['json']['status'] ?? '') === 'OK' || ($r['status'] >= 200 && $r['status'] < 300 && empty($r['json']['error_message']));
        return ['ok' => $ok, 'response' => mb_substr($r['body'] ?: $r['error'], 0, 400)];
    }

    public function sendPattern(string $mobile, string $patternCode, array $vars): array
    {
        $variable = [];
        foreach ($vars as $k => $v) $variable[(string)$k] = (string)$v;
        $r = Http::postJson($this->base . '/sms/pattern/normal/send', [
            'code' => $patternCode, 'sender' => $this->sender, 'recipient' => $mobile, 'variable' => (object)$variable,
        ], $this->headers());
        $ok = ($r['json']['status'] ?? '') === 'OK' || ($r['status'] >= 200 && $r['status'] < 300 && empty($r['json']['error_message']));
        return ['ok' => $ok, 'response' => mb_substr($r['body'] ?: $r['error'], 0, 400)];
    }

    public function credit(): array
    {
        $r = Http::request('GET', $this->base . '/credit', null, $this->headers());
        $ok = $r['status'] === 200;
        return ['ok' => $ok, 'response' => $ok ? 'اعتبار: ' . (string)($r['json']['data']['credit'] ?? '?') : mb_substr($r['body'] ?: $r['error'], 0, 300)];
    }
}

/** Melipayamak (rest.payamak-panel.com) */
final class MelipayamakDriver implements SmsDriver
{
    private string $base = 'https://rest.payamak-panel.com/api/SendSMS';

    public function __construct(private string $username, private string $password, private string $sender) {}

    public function send(string $mobile, string $text): array
    {
        $r = Http::request('POST', $this->base . '/SendSMS', [
            'username' => $this->username, 'password' => $this->password, 'to' => $mobile, 'from' => $this->sender, 'text' => $text, 'isflash' => 'false',
        ], [], false);
        $ok = ($r['json']['RetStatus'] ?? 0) == 1;
        return ['ok' => $ok, 'response' => mb_substr($r['body'] ?: $r['error'], 0, 400)];
    }

    public function sendPattern(string $mobile, string $patternCode, array $vars): array
    {
        $r = Http::request('POST', $this->base . '/BaseServiceNumber', [
            'username' => $this->username, 'password' => $this->password, 'to' => $mobile, 'bodyId' => $patternCode,
            'text' => implode(';', array_map('strval', array_values($vars))),
        ], [], false);
        $ok = ($r['json']['RetStatus'] ?? 0) == 1;
        return ['ok' => $ok, 'response' => mb_substr($r['body'] ?: $r['error'], 0, 400)];
    }

    public function credit(): array
    {
        $r = Http::request('POST', $this->base . '/GetCredit', ['username' => $this->username, 'password' => $this->password], [], false);
        $ok = ($r['json']['RetStatus'] ?? 0) == 1;
        return ['ok' => $ok, 'response' => $ok ? 'اعتبار: ' . (string)($r['json']['Value'] ?? '?') . ' پیامک' : mb_substr($r['body'] ?: $r['error'], 0, 300)];
    }
}

/** SMS.ir (api.sms.ir v1) */
final class SmsirDriver implements SmsDriver
{
    private string $base = 'https://api.sms.ir/v1';

    public function __construct(private string $apiKey, private string $sender) {}

    private function headers(): array
    {
        return ['X-API-KEY: ' . $this->apiKey];
    }

    public function send(string $mobile, string $text): array
    {
        $r = Http::postJson($this->base . '/send/bulk', ['lineNumber' => (int)$this->sender, 'messageText' => $text, 'mobiles' => [$mobile]], $this->headers());
        $ok = ($r['json']['status'] ?? 0) == 1;
        return ['ok' => $ok, 'response' => mb_substr($r['body'] ?: $r['error'], 0, 400)];
    }

    public function sendPattern(string $mobile, string $patternCode, array $vars): array
    {
        $params = [];
        foreach ($vars as $k => $v) $params[] = ['name' => (string)$k, 'value' => (string)$v];
        $r = Http::postJson($this->base . '/send/verify', ['mobile' => $mobile, 'templateId' => (int)$patternCode, 'parameters' => $params], $this->headers());
        $ok = ($r['json']['status'] ?? 0) == 1;
        return ['ok' => $ok, 'response' => mb_substr($r['body'] ?: $r['error'], 0, 400)];
    }

    public function credit(): array
    {
        $r = Http::request('GET', $this->base . '/credit', null, $this->headers());
        $ok = ($r['json']['status'] ?? 0) == 1;
        return ['ok' => $ok, 'response' => $ok ? 'اعتبار: ' . (string)($r['json']['data'] ?? '?') : mb_substr($r['body'] ?: $r['error'], 0, 300)];
    }
}
