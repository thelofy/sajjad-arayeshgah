<?php
declare(strict_types=1);

final class View
{
    private static array $shared = [];
    private static array $sections = [];

    public static function share(string $k, $v): void
    {
        self::$shared[$k] = $v;
    }

    /** Renders views/{$view}.php inside views/layouts/{$layout}.php. */
    public static function render(string $view, array $data = [], ?string $layout = 'main'): void
    {
        $content = self::partial($view, $data);
        if ($layout === null) { echo $content; return; }
        echo self::partial('layouts/' . $layout, array_merge($data, ['content' => $content]));
    }

    public static function partial(string $view, array $data = []): string
    {
        $file = APP_PATH . '/views/' . $view . '.php';
        if (!is_file($file)) throw new RuntimeException('View not found: ' . $view);
        extract(array_merge(self::$shared, $data), EXTR_SKIP);
        ob_start();
        try {
            include $file;
        } catch (Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string)ob_get_clean();
    }

    public static function error(int $code, string $msg = ''): void
    {
        $titles = [403 => 'دسترسی ندارید', 404 => 'این صفحه پیدا نشد', 405 => 'درخواست نامعتبر', 419 => 'نشست منقضی شد', 429 => 'درخواست‌ها زیاد شد', 500 => 'خطایی رخ داد', 503 => 'در حال به‌روزرسانی'];
        try {
            self::render('pages/error', ['code' => $code, 'title' => $titles[$code] ?? 'خطا', 'msg' => $msg, 'pageTitle' => $titles[$code] ?? 'خطا']);
        } catch (Throwable $e) {
            echo '<!doctype html><meta charset="utf-8"><title>خطا</title><p style="font-family:sans-serif;text-align:center;margin-top:20vh">' . e($titles[$code] ?? 'خطا') . '</p>';
        }
    }
}
