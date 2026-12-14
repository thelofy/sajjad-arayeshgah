<?php
declare(strict_types=1);

final class Logger
{
    public static function write(string $level, string $msg): void
    {
        $dir = STORAGE_PATH . '/logs';
        if (!is_dir($dir)) @mkdir($dir, 0750, true);
        $line = '[' . date('Y-m-d H:i:s') . "] {$level}: {$msg}\n";
        @file_put_contents($dir . '/app-' . date('Y-m') . '.log', $line, FILE_APPEND | LOCK_EX);
    }

    public static function error(string $msg): void { self::write('ERROR', $msg); }
    public static function info(string $msg): void { self::write('INFO', $msg); }
}
