<?php
declare(strict_types=1);

interface SmsDriver
{
    /** @return array{ok:bool, response:string} */
    public function send(string $mobile, string $text): array;

    /**
     * Send with a provider-side template (pattern). $vars is an ordered name=>value map.
     * @return array{ok:bool, response:string}
     */
    public function sendPattern(string $mobile, string $patternCode, array $vars): array;

    /** @return array{ok:bool, response:string} Balance / credit info if supported. */
    public function credit(): array;
}
