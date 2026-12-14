<?php
declare(strict_types=1);

/** Small cURL client for SMS and payment APIs. */
final class Http
{
    /** @return array{status:int, body:string, json:mixed, error:string} */
    public static function request(string $method, string $url, $data = null, array $headers = [], bool $asJson = true, int $timeout = 20): array
    {
        $ch = curl_init();
        $h = array_merge(['Accept: application/json'], $headers);
        if ($method === 'GET' && is_array($data) && $data) {
            $url .= (str_contains($url, '?') ? '&' : '?') . http_build_query($data);
        } elseif ($data !== null) {
            if ($asJson) {
                $body = json_encode($data, JSON_UNESCAPED_UNICODE);
                $h[] = 'Content-Type: application/json';
            } else {
                $body = is_array($data) ? http_build_query($data) : (string)$data;
                $h[] = 'Content-Type: application/x-www-form-urlencoded';
            }
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $h,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_USERAGENT => 'BarbershopApp/1.0',
        ]);
        $body = curl_exec($ch);
        $err = curl_error($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $body = is_string($body) ? $body : '';
        return ['status' => $status, 'body' => $body, 'json' => json_decode($body, true), 'error' => $err];
    }

    public static function postJson(string $url, array $data, array $headers = []): array
    {
        return self::request('POST', $url, $data, $headers, true);
    }
}
